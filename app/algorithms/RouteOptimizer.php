<?php

require_once __DIR__ . '/Graph.php';
require_once __DIR__ . '/Dijkstra.php';
require_once __DIR__ . '/AStar.php';

/*
|--------------------------------------------------------------------------
| MULTI-STOP ROUTE OPTIMIZER (DHL / FedEx style delivery run)
|--------------------------------------------------------------------------
| Problem: a van leaves the depot and must visit N delivery hubs.
|   Step 1  Build the road Graph from the hubs table.
|   Step 2  For every pair of interesting hubs run Dijkstra or A*
|           (each one uses the MinHeap) -> real road cost matrix.
|   Step 3  Greedy nearest-neighbour tour from the depot.
|   Step 4  2-opt improvement: reverse segments while it gets shorter.
|   Step 5  Expand the tour into the full hub-by-hub road path.
*/

class RouteOptimizer
{
    const SERVICE_MINUTES_PER_STOP = 5;

    private $graph;
    private $algorithm;
    private $weightMode;
    private $edges;

    public $nodesExplored = 0;
    public $searchesRun = 0;
    public $heapOperations = 0;

    public function __construct($hubs, $edges, $algorithm = 'dijkstra', $weightMode = 'distance')
    {
        $this->algorithm = $algorithm === 'astar' ? 'astar' : 'dijkstra';
        $this->weightMode = $weightMode === 'time' ? 'time' : 'distance';
        $this->graph = Graph::fromNetwork($hubs, $edges, $this->weightMode);
        $this->edges = $edges;
    }

    public function getGraph()
    {
        return $this->graph;
    }

    /**
     * Run the selected single-pair algorithm and keep statistics.
     */
    public function findPath($fromId, $toId)
    {
        if ($this->algorithm === 'astar') {
            $result = AStar::shortestPath($this->graph, $fromId, $toId, $this->weightMode);
        } else {
            $result = Dijkstra::shortestPath($this->graph, $fromId, $toId);
        }

        $this->searchesRun++;
        $this->nodesExplored += count($result['explored']);
        $this->heapOperations += $result['heap_pushes'] + $result['heap_pops'];

        return $result;
    }

    /**
     * @param int   $depotId Start hub
     * @param array $stops   [['key' => deliveryId, 'hub_id' => int], ...]
     * @return array Ordered stops, hub path, coordinate path and totals.
     */
    public function optimize($depotId, $stops)
    {
        $startTime = microtime(true);

        // Unique hubs we must visit (several parcels can share one hub).
        $targetHubs = [];

        foreach ($stops as $stop) {
            $hubId = (int) $stop['hub_id'];

            if ($hubId !== $depotId && !in_array($hubId, $targetHubs, true)) {
                $targetHubs[] = $hubId;
            }
        }

        // Step 2: pairwise cost matrix.
        $points = array_merge([$depotId], $targetHubs);
        $paths = [];

        foreach ($points as $from) {
            foreach ($points as $to) {
                if ($from === $to) {
                    continue;
                }

                if (isset($paths[$to . '-' . $from])) {
                    $reverse = $paths[$to . '-' . $from];
                    $reverse['path'] = array_reverse($reverse['path']);
                    $paths[$from . '-' . $to] = $reverse;
                    continue;
                }

                $paths[$from . '-' . $to] = $this->findPath($from, $to);
            }
        }

        // Step 3: nearest neighbour.
        $tour = [];
        $remaining = $targetHubs;
        $current = $depotId;

        while (count($remaining) > 0) {
            $bestIndex = 0;
            $bestCost = INF;

            for ($index = 0; $index < count($remaining); $index++) {
                $cost = $paths[$current . '-' . $remaining[$index]]['cost'] ?? INF;

                if ($cost < $bestCost) {
                    $bestCost = $cost;
                    $bestIndex = $index;
                }
            }

            $current = $remaining[$bestIndex];
            $tour[] = $current;
            array_splice($remaining, $bestIndex, 1);
        }

        $greedyCost = $this->tourCost($depotId, $tour, $paths);

        // Step 4: 2-opt.
        $tour = $this->twoOpt($depotId, $tour, $paths);
        $finalCost = $this->tourCost($depotId, $tour, $paths);

        // Step 5: expand into a full road path.
        $hubPath = [$depotId];
        $hubIndexInPath = [];

        $previousHub = $depotId;

        foreach ($tour as $hubId) {
            $leg = $paths[$previousHub . '-' . $hubId]['path'];

            for ($index = 1; $index < count($leg); $index++) {
                $hubPath[] = $leg[$index];
            }

            $hubIndexInPath[$hubId] = count($hubPath) - 1;
            $previousHub = $hubId;
        }

        $coordinates = [];
        $totalKm = 0;
        $totalMinutes = 0;

        for ($index = 0; $index < count($hubPath); $index++) {
            $vertex = $this->graph->getVertex($hubPath[$index]);
            $coordinates[] = [$vertex['latitude'], $vertex['longitude']];

            if ($index > 0) {
                $km = $this->graph->edgeDistance($hubPath[$index - 1], $hubPath[$index]);
                $totalKm += $km;
                $totalMinutes += ($km / $this->edgeSpeed($hubPath[$index - 1], $hubPath[$index])) * 60;
            }
        }

        // Order the original stops by tour position.
        $orderedStops = [];
        $previousIndex = 0;

        foreach ($tour as $hubId) {
            $pathIndex = $hubIndexInPath[$hubId];
            $legKm = 0;

            for ($index = $previousIndex + 1; $index <= $pathIndex; $index++) {
                $legKm += $this->graph->edgeDistance($hubPath[$index - 1], $hubPath[$index]);
            }

            foreach ($stops as $stop) {
                if ((int) $stop['hub_id'] === $hubId) {
                    $stop['path_index'] = $pathIndex;
                    $stop['leg_distance_km'] = round($legKm, 2);
                    $orderedStops[] = $stop;
                    $legKm = 0;
                }
            }

            $previousIndex = $pathIndex;
        }

        foreach ($stops as $stop) {
            if ((int) $stop['hub_id'] === $depotId) {
                $stop['path_index'] = 0;
                $stop['leg_distance_km'] = 0;
                array_unshift($orderedStops, $stop);
            }
        }

        $totalMinutes += count($stops) * self::SERVICE_MINUTES_PER_STOP;

        return [
            'algorithm'        => $this->algorithm,
            'optimize_by'      => $this->weightMode,
            'stops'            => $orderedStops,
            'hub_path'         => $hubPath,
            'path'             => $coordinates,
            'total_km'         => round($totalKm, 2),
            'estimated_minutes'=> (int) ceil($totalMinutes),
            'greedy_cost'      => round($greedyCost, 2),
            'optimized_cost'   => round($finalCost, 2),
            'nodes_explored'   => $this->nodesExplored,
            'searches_run'     => $this->searchesRun,
            'heap_operations'  => $this->heapOperations,
            'compute_ms'       => round((microtime(true) - $startTime) * 1000, 3)
        ];
    }

    private function tourCost($depotId, $tour, $paths)
    {
        $total = 0;
        $previous = $depotId;

        foreach ($tour as $hubId) {
            $total += $paths[$previous . '-' . $hubId]['cost'] ?? INF;
            $previous = $hubId;
        }

        return $total;
    }

    private function twoOpt($depotId, $tour, $paths)
    {
        $improved = true;
        $bestCost = $this->tourCost($depotId, $tour, $paths);
        $size = count($tour);

        while ($improved) {
            $improved = false;

            for ($first = 0; $first < $size - 1; $first++) {
                for ($second = $first + 1; $second < $size; $second++) {
                    $candidate = $tour;
                    $segment = array_reverse(array_slice($tour, $first, $second - $first + 1));
                    array_splice($candidate, $first, $second - $first + 1, $segment);

                    $candidateCost = $this->tourCost($depotId, $candidate, $paths);

                    if ($candidateCost + 0.0001 < $bestCost) {
                        $tour = $candidate;
                        $bestCost = $candidateCost;
                        $improved = true;
                    }
                }
            }
        }

        return $tour;
    }

    private function edgeSpeed($fromId, $toId)
    {
        foreach ($this->edges as $edge) {
            $a = (int) $edge['from_hub_id'];
            $b = (int) $edge['to_hub_id'];

            if (($a === $fromId && $b === $toId) || ($a === $toId && $b === $fromId)) {
                return max(1, (int) $edge['speed_kmh']);
            }
        }

        return 30;
    }
}
