<?php

require_once __DIR__ . '/MinHeap.php';
require_once __DIR__ . '/Graph.php';
require_once __DIR__ . '/Dijkstra.php';

/*
|--------------------------------------------------------------------------
| ALGORITHM 4 - A* SEARCH
|--------------------------------------------------------------------------
| Same as Dijkstra, but the heap is ordered by
|     f(n) = g(n) + h(n)
| g(n) = real cost from the start, h(n) = straight-line estimate to the goal.
| Because the straight line is never longer than the road, h is admissible
| and A* still returns the optimal path while exploring fewer hubs.
| In 'time' mode, h converts km to minutes at the fastest road speed.
*/

class AStar
{
    const MAX_SPEED_KMH = 45;

    public static function shortestPath($graph, $startId, $goalId, $weightMode = 'distance')
    {
        $goal = $graph->getVertex($goalId);
        $gScore = [];
        $previous = [];
        $closed = [];
        $exploredOrder = [];

        foreach ($graph->getVertices() as $id => $data) {
            $gScore[$id] = INF;
        }

        $gScore[$startId] = 0;
        $heap = new MinHeap();
        $heap->push(self::heuristic($graph->getVertex($startId), $goal, $weightMode), $startId);

        while (!$heap->isEmpty()) {
            $item = $heap->pop();
            $current = $item[1];

            if (isset($closed[$current])) {
                continue;
            }

            $closed[$current] = true;
            $exploredOrder[] = $current;

            if ($current === $goalId) {
                break;
            }

            foreach ($graph->getNeighbors($current) as $edge) {
                $neighbor = $edge['to'];

                if (isset($closed[$neighbor])) {
                    continue;
                }

                $tentative = $gScore[$current] + $edge['weight'];

                if ($tentative < $gScore[$neighbor]) {
                    $gScore[$neighbor] = $tentative;
                    $previous[$neighbor] = $current;
                    $fScore = $tentative + self::heuristic($graph->getVertex($neighbor), $goal, $weightMode);
                    $heap->push($fScore, $neighbor);
                }
            }
        }

        return PathResult::build($graph, $startId, $goalId, $gScore, $previous, $exploredOrder, $heap);
    }

    private static function heuristic($from, $to, $weightMode)
    {
        $km = Graph::haversineKm($from['latitude'], $from['longitude'], $to['latitude'], $to['longitude']);

        if ($weightMode === 'time') {
            return ($km / self::MAX_SPEED_KMH) * 60;
        }

        return $km;
    }
}
