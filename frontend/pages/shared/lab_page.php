<?php

/*
| Algorithm Lab: Dijkstra vs A* on the real hub graph, explored hubs animated.
*/

$hubs = NetworkService::getHubs();
$algoStats = AnalyticsService::getAlgorithmStats();

$activePage = $portalUser['role'] === 'admin' ? 'network' : 'lab';
$pageTitle = 'Algorithm Lab';
$pageSubtitle = 'Watch Dijkstra and A* search the Lahore road graph';
$useMap = true;
$pageScripts = ['pages/algorithm-lab.js'];

ob_start();
?>

<section class="grid grid-side">
    <div class="grid" style="align-content:start">
        <form class="card reveal" id="lab-form">
            <div class="card__head"><div><h2>Run a search</h2><p>Same graph, same heap, two strategies</p></div></div>
            <div class="card__body form">
                <div class="field"><label for="lab-from">From hub</label><select class="select" id="lab-from" required><?= hub_options($hubs, 20) ?></select></div>
                <div class="field"><label for="lab-to">To hub</label><select class="select" id="lab-to" required><?= hub_options($hubs, 5) ?></select></div>
                <div class="segmented" role="radiogroup" aria-label="Edge weight">
                    <label><input type="radio" name="lab-mode" value="distance" checked><span>Weight = km</span></label>
                    <label><input type="radio" name="lab-mode" value="time"><span>Weight = minutes</span></label>
                </div>
                <button class="btn btn--primary" type="submit"><?= navix_icon('play') ?> Run both algorithms</button>
            </div>
        </form>

        <div class="algo-card" id="card-dijkstra">
            <h3><span class="swatch" style="background:#176BFF"></span> Dijkstra</h3>
            <dl class="kv"><dt>Path</dt><dd>—</dd></dl>
        </div>
        <div class="algo-card" id="card-astar">
            <h3><span class="swatch" style="background:#F59E0B"></span> A* Search</h3>
            <dl class="kv"><dt>Path</dt><dd>—</dd></dl>
        </div>
    </div>

    <div class="grid" style="align-content:start">
        <div class="card reveal">
            <div class="card__head">
                <div><h2>Search animation</h2><p id="lab-caption">Hubs light up in the order each algorithm pops them from the Min-Heap</p></div>
                <div class="segmented" role="radiogroup" aria-label="Show algorithm">
                    <label><input type="radio" name="lab-show" value="dijkstra" checked><span>Dijkstra</span></label>
                    <label><input type="radio" name="lab-show" value="astar"><span>A*</span></label>
                </div>
            </div>
            <div class="map map--tall" id="lab-map"></div>
        </div>

        <div class="grid grid-2">
            <div class="code-note reveal">
                <strong>Graph</strong> — <?= count($hubs) ?> hubs are vertices, road links are weighted edges (adjacency list in <code>app/algorithms/Graph.php</code>).<br>
                <strong>Min-Heap</strong> — a binary heap always returns the cheapest frontier hub in O(log n) (<code>MinHeap.php</code>).<br>
                <strong>Dijkstra</strong> — expands by real cost g(n) only, so it searches in every direction (<code>Dijkstra.php</code>).<br>
                <strong>A*</strong> — expands by g(n) + h(n), where h is the straight-line distance to the goal, so it heads towards the goal and explores fewer hubs with the same optimal answer (<code>AStar.php</code>).
            </div>
            <div class="card reveal">
                <div class="card__head"><div><h2>Real routes so far</h2><p>Averages from saved routes</p></div></div>
                <div class="card__body">
                    <?php if (count($algoStats) === 0): ?>
                        <p class="text-muted">No routes planned yet.</p>
                    <?php else: ?>
                        <dl class="kv">
                            <?php foreach ($algoStats as $row): ?>
                                <dt><?= e(Route::ALGORITHMS[$row['algorithm']]) ?> (<?= (int) $row['routes'] ?>)</dt>
                                <dd><?= round((float) $row['avg_nodes']) ?> hubs · <?= round((float) $row['avg_ms'], 2) ?> ms</dd>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
