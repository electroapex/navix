<?php

/*
|--------------------------------------------------------------------------
| NETWORK CONTROLLER - road graph for maps, algorithm lab, edge edits
|--------------------------------------------------------------------------
*/

class NetworkController
{
    /** GET network/graph - hubs + edges for maps (any signed-in role). */
    public static function apiGraph($user, $input)
    {
        return ['success' => true, 'data' => NetworkService::getNetworkForMap()];
    }

    /** GET network/compare - Dijkstra vs A* side by side. */
    public static function apiCompare($user, $input)
    {
        return NetworkService::compareAlgorithms(
            (int) ($input['from'] ?? 0),
            (int) ($input['to'] ?? 0),
            (string) ($input['mode'] ?? 'distance')
        );
    }

    /** POST network/edge - admin changes traffic or closes a road. */
    public static function apiEdge($user, $input)
    {
        return NetworkService::updateEdge(
            (int) ($input['edge_id'] ?? 0),
            (string) ($input['traffic'] ?? ''),
            !empty($input['active'])
        );
    }
}
