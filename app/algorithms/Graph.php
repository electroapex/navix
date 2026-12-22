<?php

/*
|--------------------------------------------------------------------------
| ALGORITHM 2 - WEIGHTED UNDIRECTED GRAPH (adjacency list)
|--------------------------------------------------------------------------
| Vertices are hubs (id => data with lat/lng). Every road link is stored in
| both directions. Edge weight is either distance (km) or travel time (min),
| chosen when the graph is built.
*/

class Graph
{
    private $vertices = [];
    private $adjacency = [];

    /**
     * Build the road graph from hub and edge rows.
     *
     * @param array  $hubs  Rows from HubDao::findAll()
     * @param array  $edges Rows from HubDao::findActiveEdges()
     * @param string $weightMode 'distance' or 'time'
     */
    public static function fromNetwork($hubs, $edges, $weightMode = 'distance')
    {
        $graph = new Graph();

        foreach ($hubs as $hub) {
            $graph->addVertex((int) $hub['id'], [
                'id'        => (int) $hub['id'],
                'code'      => $hub['code'],
                'name'      => $hub['name'],
                'latitude'  => (float) $hub['latitude'],
                'longitude' => (float) $hub['longitude']
            ]);
        }

        foreach ($edges as $edge) {
            $distance = (float) $edge['distance_km'];
            $weight = $distance;

            if ($weightMode === 'time') {
                $speed = max(1, (int) $edge['speed_kmh']);
                $weight = ($distance / $speed) * 60;     // minutes
            }

            $graph->addEdge((int) $edge['from_hub_id'], (int) $edge['to_hub_id'], $weight, $distance);
        }

        return $graph;
    }

    public function addVertex($id, $data)
    {
        $this->vertices[$id] = $data;

        if (!isset($this->adjacency[$id])) {
            $this->adjacency[$id] = [];
        }
    }

    public function addEdge($fromId, $toId, $weight, $distanceKm)
    {
        $this->adjacency[$fromId][] = ['to' => $toId, 'weight' => $weight, 'distance' => $distanceKm];
        $this->adjacency[$toId][] = ['to' => $fromId, 'weight' => $weight, 'distance' => $distanceKm];
    }

    public function hasVertex($id)
    {
        return isset($this->vertices[$id]);
    }

    public function getVertex($id)
    {
        return $this->vertices[$id] ?? null;
    }

    public function getVertices()
    {
        return $this->vertices;
    }

    public function getNeighbors($id)
    {
        return $this->adjacency[$id] ?? [];
    }

    /**
     * Real road distance (km) of the direct edge between two hubs.
     */
    public function edgeDistance($fromId, $toId)
    {
        foreach ($this->getNeighbors($fromId) as $edge) {
            if ($edge['to'] === $toId) {
                return $edge['distance'];
            }
        }

        return 0;
    }

    /**
     * Straight-line (great-circle) distance in km. Used as the A* heuristic.
     */
    public static function haversineKm($latA, $lngA, $latB, $lngB)
    {
        $earthRadius = 6371;
        $deltaLat = deg2rad($latB - $latA);
        $deltaLng = deg2rad($lngB - $lngA);

        $h = sin($deltaLat / 2) * sin($deltaLat / 2)
            + cos(deg2rad($latA)) * cos(deg2rad($latB)) * sin($deltaLng / 2) * sin($deltaLng / 2);

        return 2 * $earthRadius * asin(sqrt($h));
    }
}
