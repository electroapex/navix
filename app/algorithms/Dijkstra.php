<?php

require_once __DIR__ . '/MinHeap.php';
require_once __DIR__ . '/Graph.php';

/*
|--------------------------------------------------------------------------
| ALGORITHM 3 - DIJKSTRA SHORTEST PATH
|--------------------------------------------------------------------------
| Steps:
|   1. distance[start] = 0, every other distance = infinity
|   2. push start into the MinHeap
|   3. pop the closest unvisited hub, mark it visited
|   4. relax each neighbour: if distance[current] + weight is smaller,
|      store it, remember the previous hub and push the neighbour
|   5. stop when the goal is popped (or the heap is empty)
| Complexity: O((V + E) log V) with the binary heap.
*/

class Dijkstra
{
    /**
     * @return array ['found', 'cost', 'distance_km', 'path' => [hubIds], 'explored' => [hubIds], 'heap_pushes', 'heap_pops']
     */
    public static function shortestPath($graph, $startId, $goalId)
    {
        $distance = [];
        $previous = [];
        $visited = [];
        $exploredOrder = [];

        foreach ($graph->getVertices() as $id => $data) {
            $distance[$id] = INF;
        }

        $distance[$startId] = 0;
        $heap = new MinHeap();
        $heap->push(0, $startId);

        while (!$heap->isEmpty()) {
            $item = $heap->pop();
            $current = $item[1];

            if (isset($visited[$current])) {
                continue;               // stale heap entry
            }

            $visited[$current] = true;
            $exploredOrder[] = $current;

            if ($current === $goalId) {
                break;
            }

            foreach ($graph->getNeighbors($current) as $edge) {
                $neighbor = $edge['to'];

                if (isset($visited[$neighbor])) {
                    continue;
                }

                $newCost = $distance[$current] + $edge['weight'];

                if ($newCost < $distance[$neighbor]) {
                    $distance[$neighbor] = $newCost;
                    $previous[$neighbor] = $current;
                    $heap->push($newCost, $neighbor);
                }
            }
        }

        return PathResult::build($graph, $startId, $goalId, $distance, $previous, $exploredOrder, $heap);
    }
}

/*
| Shared helper that walks the "previous" links backwards into a path.
*/
class PathResult
{
    public static function build($graph, $startId, $goalId, $cost, $previous, $exploredOrder, $heap)
    {
        $found = isset($cost[$goalId]) && $cost[$goalId] !== INF;
        $path = [];

        if ($found) {
            $step = $goalId;

            while ($step !== $startId) {
                array_unshift($path, $step);
                $step = $previous[$step];
            }

            array_unshift($path, $startId);
        }

        $distanceKm = 0;

        for ($index = 1; $index < count($path); $index++) {
            $distanceKm += $graph->edgeDistance($path[$index - 1], $path[$index]);
        }

        return [
            'found'       => $found,
            'cost'        => $found ? round($cost[$goalId], 3) : null,
            'distance_km' => round($distanceKm, 2),
            'path'        => $path,
            'explored'    => $exploredOrder,
            'heap_pushes' => $heap->pushCount,
            'heap_pops'   => $heap->popCount
        ];
    }
}
