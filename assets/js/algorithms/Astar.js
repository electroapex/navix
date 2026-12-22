/*
|--------------------------------------------------------------------------
| NAVIX ALGORITHMS - A*
|--------------------------------------------------------------------------
| Heuristic shortest-path search. The default heuristic is the straight-line
| (haversine) distance between vertex coordinates, which is admissible only
| when edge weights are themselves straight-line distances. It falls back to
| zero when coordinates are missing, degrading safely to Dijkstra.
*/

/**
 * A* search on a non-negative weighted graph. Never mutates the graph.
 * Runs in O((V + E) log V) worst case.
 */
class AStar {
    /**
     * @param {Graph} graph The graph to search.
     * @param {Function|null} heuristic Optional function(dataFrom, dataTo)
     *   returning a non-negative, admissible estimate in edge-weight units.
     */
    constructor(graph, heuristic) {
        if (!graph || typeof graph.getNeighbors !== "function") {
            throw new Error("AStar: a Graph instance is required.");
        }

        this.graph = graph;

        if (typeof heuristic === "function") {
            this.heuristic = heuristic;
        } else {
            this.heuristic = AStar.straightLineHeuristic;
        }
    }

    /**
     * Default admissible heuristic: haversine kilometres, or zero.
     * @param {Object} fromData Payload of the current vertex.
     * @param {Object} toData Payload of the target vertex.
     * @returns {number} Straight-line kilometres, or 0 when unavailable.
     */
    static straightLineHeuristic(fromData, toData) {
        if (!AStar.hasCoordinates(fromData) || !AStar.hasCoordinates(toData)) {
            return 0;
        }

        return haversineKm(
            fromData.latitude,
            fromData.longitude,
            toData.latitude,
            toData.longitude
        );
    }

    /**
     * Find the cheapest path from source to target.
     * @param {string|number} sourceId Starting vertex id.
     * @param {string|number} targetId Destination vertex id.
     * @returns {Object} { distance, path: [ids], explored }.
     *   Unreachable targets give Infinity, an empty path and the full explored count.
     */
    search(sourceId, targetId) {
        const source = String(sourceId);
        const target = String(targetId);
        const sourceVertex = this.requireVertex(source, "source");
        const targetVertex = this.requireVertex(target, "target");

        const gScore = {};
        const cameFrom = {};
        const closed = {};
        const heap = new MinHeap();
        const vertices = this.graph.vertices();
        let explored = 0;

        for (let index = 0; index < vertices.length; index++) {
            gScore[vertices[index].id] = Infinity;
        }

        gScore[source] = 0;
        heap.insert(source, this.estimate(sourceVertex, targetVertex));

        while (!heap.isEmpty()) {
            const current = heap.extractMin();

            if (closed[current]) {
                continue;
            }

            closed[current] = true;
            explored = explored + 1;

            if (current === target) {
                break;
            }

            const currentVertex = this.graph.getVertex(current);
            const neighbors = this.graph.getNeighbors(current);

            for (let edgeIndex = 0; edgeIndex < neighbors.length; edgeIndex++) {
                const edge = neighbors[edgeIndex];
                const tentative = gScore[current] + edge.weight;

                if (tentative >= gScore[edge.to]) {
                    continue;
                }

                gScore[edge.to] = tentative;
                cameFrom[edge.to] = current;

                const neighborVertex = this.graph.getVertex(edge.to);
                const priority = tentative + this.estimate(
                    neighborVertex,
                    targetVertex
                );

                heap.insert(edge.to, priority);
            }
        }

        return {
            distance: gScore[target],
            path: this.buildPath(cameFrom, source, target),
            explored: explored
        };
    }

    /**
     * Call the configured heuristic safely.
     * @param {Object} fromVertex Vertex payload holder.
     * @param {Object} toVertex Target vertex payload holder.
     * @returns {number} Non-negative estimate.
     */
    estimate(fromVertex, toVertex) {
        const value = this.heuristic(fromVertex.data, toVertex.data);

        if (typeof value !== "number" || !isFinite(value) || value < 0) {
            throw new Error("AStar: heuristic must return a finite number >= 0.");
        }

        return value;
    }

    /**
     * Rebuild the path from predecessor links.
     * @param {Object} cameFrom Map of id to predecessor id.
     * @param {string} source Normalised source id.
     * @param {string} target Normalised target id.
     * @returns {Array} Source-to-target ids, or [] when unreachable.
     */
    buildPath(cameFrom, source, target) {
        if (!Object.prototype.hasOwnProperty.call(cameFrom, target) &&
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

            current = cameFrom[current];
        }

        if (path[path.length - 1] !== source) {
            return [];
        }

        return path.reverse();
    }

    /**
     * Validate a vertex id and return its data.
     * @param {string} id Normalised id.
     * @param {string} label Role of the vertex in the search.
     * @returns {Object} { id, data } copy.
     */
    requireVertex(id, label) {
        if (!this.graph.hasVertex(id)) {
            throw new Error(
                "AStar: unknown " + label + " vertex '" + id + "'."
            );
        }

        return this.graph.getVertex(id);
    }

    /**
     * Whether a vertex payload carries usable coordinates.
     * @param {Object} data Vertex payload.
     * @returns {boolean}
     */
    static hasCoordinates(data) {
        if (!data) {
            return false;
        }

        return (
            typeof data.latitude === "number" &&
            isFinite(data.latitude) &&
            typeof data.longitude === "number" &&
            isFinite(data.longitude)
        );
    }
}
