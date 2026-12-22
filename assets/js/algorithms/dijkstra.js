/*
|--------------------------------------------------------------------------
| NAVIX ALGORITHMS - DIJKSTRA
|--------------------------------------------------------------------------
| Shortest paths on a non-negative weighted graph. Uses Graph + MinHeap.
*/

/**
 * Dijkstra shortest-path search. Never mutates the supplied graph.
 * Runs in O((V + E) log V).
 */
class Dijkstra {
    /**
     * @param {Graph} graph The graph to search.
     */
    constructor(graph) {
        if (!graph || typeof graph.getNeighbors !== "function") {
            throw new Error("Dijkstra: a Graph instance is required.");
        }

        this.graph = graph;
    }

    /**
     * Find the cheapest path from source to target.
     * @param {string|number} sourceId Starting vertex id.
     * @param {string|number} targetId Destination vertex id.
     * @returns {Object} { distance, path: [ids], visitedCount }.
     *   Unreachable targets give Infinity, an empty path and the full visit count.
     */
    shortestPath(sourceId, targetId) {
        const source = String(sourceId);
        const target = String(targetId);
        const result = this.compute(source, target);
        const path = this.buildPath(result.previous, source, target);

        return {
            distance: result.distances[target],
            path: path,
            visitedCount: result.visitedCount
        };
    }

    /**
     * Compute the cheapest distance from a source to every reachable vertex.
     * @param {string|number} sourceId Starting vertex id.
     * @returns {Object} Map of vertex id to distance (Infinity when unreachable).
     */
    distancesFrom(sourceId) {
        const source = String(sourceId);
        const result = this.compute(source, null);

        return result.distances;
    }

    /**
     * Core Dijkstra loop shared by shortestPath and distancesFrom.
     * @param {string} source Normalised source id.
     * @param {string|null} stopAt Target id, or null to explore everything.
     * @returns {Object} { distances, previous, visitedCount }.
     */
    compute(source, stopAt) {
        this.requireVertex(source, "source");

        if (stopAt !== null) {
            this.requireVertex(stopAt, "target");
        }

        const distances = {};
        const previous = {};
        const visited = {};
        const heap = new MinHeap();
        const vertices = this.graph.vertices();
        let visitedCount = 0;

        for (let index = 0; index < vertices.length; index++) {
            distances[vertices[index].id] = Infinity;
        }

        distances[source] = 0;
        heap.insert(source, 0);

        while (!heap.isEmpty()) {
            const current = heap.extractMin();

            if (visited[current]) {
                continue;
            }

            visited[current] = true;
            visitedCount = visitedCount + 1;

            if (current === stopAt) {
                break;
            }

            const neighbors = this.graph.getNeighbors(current);

            for (let edgeIndex = 0; edgeIndex < neighbors.length; edgeIndex++) {
                const edge = neighbors[edgeIndex];
                const alternative = distances[current] + edge.weight;

                if (alternative < distances[edge.to]) {
                    distances[edge.to] = alternative;
                    previous[edge.to] = current;
                    heap.insert(edge.to, alternative);
                }
            }
        }

        return {
            distances: distances,
            previous: previous,
            visitedCount: visitedCount
        };
    }

    /**
     * Rebuild the path by walking predecessor links backwards.
     * @param {Object} previous Map of vertex id to predecessor id.
     * @param {string} source Normalised source id.
     * @param {string} target Normalised target id.
     * @returns {Array} Source-to-target vertex ids, or [] when unreachable.
     */
    buildPath(previous, source, target) {
        if (!Object.prototype.hasOwnProperty.call(previous, target) &&
            source !== target) {
            return [];
        }

        const path = [];
        let current = target;

        while (current !== undefined && current !== null) {
            path.push(current);

            if (current === source) {
                break;
            }

            current = previous[current];
        }

        if (path[path.length - 1] !== source) {
            return [];
        }

        return path.reverse();
    }

    /**
     * Fail fast on an unknown vertex id.
     * @param {string} id Normalised id.
     * @param {string} label Human-readable role of the vertex.
     * @returns {void}
     */
    requireVertex(id, label) {
        if (!this.graph.hasVertex(id)) {
            throw new Error(
                "Dijkstra: unknown " + label + " vertex '" + id + "'."
            );
        }
    }
}
