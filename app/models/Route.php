<?php

class Route
{
    const STATUSES = ['planned', 'dispatched', 'in_progress', 'completed', 'cancelled'];
    const ALGORITHMS = ['dijkstra' => 'Dijkstra', 'astar' => 'A* Search'];
    const OPTIMIZE_BY = ['distance' => 'Shortest distance', 'time' => 'Fastest time (traffic aware)'];
    const AVERAGE_SPEED_KMH = 28;
}
