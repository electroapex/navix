<?php

/*
|--------------------------------------------------------------------------
| NETWORK SERVICE - road graph + single-pair algorithm runs
|--------------------------------------------------------------------------
*/

class NetworkService
{
    public static function getHubs()
    {
        return DaoFactory::getHubDao()->findAll();
    }

    public static function getDepot()
    {
        return DaoFactory::getHubDao()->findDepot();
    }

    /**
     * Hubs + edges in a JSON-friendly shape for the Leaflet network map.
     */
    public static function getNetworkForMap()
    {
        $hubs = [];

        foreach (DaoFactory::getHubDao()->findAll() as $hub) {
            $hubs[] = [
                'id'       => (int) $hub['id'],
                'code'     => $hub['code'],
                'name'     => $hub['name'],
                'area'     => $hub['area'],
                'lat'      => (float) $hub['latitude'],
                'lng'      => (float) $hub['longitude'],
                'is_depot' => (int) $hub['is_depot'] === 1
            ];
        }

        $edges = [];

        foreach (DaoFactory::getHubDao()->findAllEdgesWithNames() as $edge) {
            $edges[] = [
                'id'          => (int) $edge['id'],
                'from'        => (int) $edge['from_hub_id'],
                'to'          => (int) $edge['to_hub_id'],
                'from_name'   => $edge['from_name'],
                'to_name'     => $edge['to_name'],
                'distance_km' => (float) $edge['distance_km'],
                'speed_kmh'   => (int) $edge['speed_kmh'],
                'traffic'     => $edge['traffic_level'],
                'active'      => (int) $edge['is_active'] === 1
            ];
        }

        return ['hubs' => $hubs, 'edges' => $edges];
    }

    public static function buildOptimizer($algorithm, $optimizeBy)
    {
        $hubDao = DaoFactory::getHubDao();

        return new RouteOptimizer($hubDao->findAll(), $hubDao->findActiveEdges(), $algorithm, $optimizeBy);
    }

    /**
     * Run Dijkstra AND A* between two hubs so the Algorithm Lab can compare them.
     */
    public static function compareAlgorithms($fromHubId, $toHubId, $optimizeBy)
    {
        $hubDao = DaoFactory::getHubDao();
        $hubs = $hubDao->findAll();
        $edges = $hubDao->findActiveEdges();
        $mode = $optimizeBy === 'time' ? 'time' : 'distance';
        $graph = Graph::fromNetwork($hubs, $edges, $mode);

        if (!$graph->hasVertex($fromHubId) || !$graph->hasVertex($toHubId)) {
            return ['success' => false, 'message' => 'Please choose two valid hubs.'];
        }

        $results = [];
        $runners = ['dijkstra', 'astar'];

        foreach ($runners as $name) {
            $start = microtime(true);

            if ($name === 'astar') {
                $result = AStar::shortestPath($graph, $fromHubId, $toHubId, $mode);
            } else {
                $result = Dijkstra::shortestPath($graph, $fromHubId, $toHubId);
            }

            $result['compute_ms'] = round((microtime(true) - $start) * 1000, 3);
            $result['minutes'] = self::pathMinutes($result['path'], $edges);
            $results[$name] = $result;
        }

        return [
            'success'     => true,
            'optimize_by' => $mode,
            'results'     => $results,
            'hub_count'   => count($hubs),
            'edge_count'  => count($edges)
        ];
    }

    /**
     * Road distance + path between two hubs using Dijkstra (used for price quotes).
     */
    public static function roadPath($fromHubId, $toHubId)
    {
        $hubDao = DaoFactory::getHubDao();
        $graph = Graph::fromNetwork($hubDao->findAll(), $hubDao->findActiveEdges(), 'distance');
        $empty = ['distance_km' => 0, 'path' => []];

        if (!$graph->hasVertex((int) $fromHubId) || !$graph->hasVertex((int) $toHubId)) {
            return $empty;
        }

        if ((int) $fromHubId === (int) $toHubId) {
            $hub = $graph->getVertex((int) $fromHubId);

            return ['distance_km' => 0, 'path' => [[$hub['latitude'], $hub['longitude']]]];
        }

        $result = Dijkstra::shortestPath($graph, (int) $fromHubId, (int) $toHubId);

        if (!$result['found']) {
            return $empty;
        }

        $coordinates = [];

        foreach ($result['path'] as $hubId) {
            $hub = $graph->getVertex($hubId);
            $coordinates[] = [$hub['latitude'], $hub['longitude']];
        }

        return ['distance_km' => $result['distance_km'], 'path' => $coordinates];
    }

    public static function roadDistanceKm($fromHubId, $toHubId)
    {
        $road = self::roadPath($fromHubId, $toHubId);

        return $road['distance_km'];
    }

    public static function pathMinutes($path, $edges)
    {
        $minutes = 0;

        for ($index = 1; $index < count($path); $index++) {
            foreach ($edges as $edge) {
                $a = (int) $edge['from_hub_id'];
                $b = (int) $edge['to_hub_id'];

                if (($a === $path[$index - 1] && $b === $path[$index]) || ($b === $path[$index - 1] && $a === $path[$index])) {
                    $minutes += ((float) $edge['distance_km'] / max(1, (int) $edge['speed_kmh'])) * 60;
                    break;
                }
            }
        }

        return (int) ceil($minutes);
    }

    public static function updateEdge($edgeId, $trafficLevel, $isActive)
    {
        $speeds = ['low' => 45, 'medium' => 32, 'high' => 20];

        if (!isset($speeds[$trafficLevel])) {
            return ['success' => false, 'message' => 'Invalid traffic level.'];
        }

        DaoFactory::getHubDao()->updateEdge((int) $edgeId, $trafficLevel, $speeds[$trafficLevel], $isActive ? 1 : 0);

        return ['success' => true, 'message' => 'Road link updated. New routes will use it immediately.'];
    }
}
