/*
|--------------------------------------------------------------------------
| NAVIX ALGORITHMS - GRAPH
|--------------------------------------------------------------------------
| Weighted, directed graph. Also exposes the shared haversine helper used
| by AStar and RouteOptimizer (straight-line estimates only).
*/

/**
 * Compute the great-circle distance between two coordinates in kilometres.
 * This is a STRAIGHT-LINE estimate, never a road distance or travel time.
 * @param {number} latitudeA Latitude of the first point.
 * @param {number} longitudeA Longitude of the first point.
 * @param {number} latitudeB Latitude of the second point.
 * @param {number} longitudeB Longitude of the second point.
 * @returns {number} Straight-line distance in kilometres.
 */
function haversineKm(latitudeA, longitudeA, latitudeB, longitudeB) {
    const earthRadiusKm = 6371;
    const toRadians = Math.PI / 180;

    const deltaLatitude = (latitudeB - latitudeA) * toRadians;
    const deltaLongitude = (longitudeB - longitudeA) * toRadians;

    const a =
        Math.sin(deltaLatitude / 2) * Math.sin(deltaLatitude / 2) +
        Math.cos(latitudeA * toRadians) *
        Math.cos(latitudeB * toRadians) *
        Math.sin(deltaLongitude / 2) *
        Math.sin(deltaLongitude / 2);

    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

    return earthRadiusKm * c;
}

/**
 * Weighted directed graph. Edges may optionally be added in both directions.
 * Adding a vertex or neighbour is O(1) average; reading all edges is O(E).
 */
class Graph {
    /**
     * Create an empty graph.
     */
    constructor() {
        this.verticesById = {};
        this.edgesById = {};
        this.edgeList = [];
    }

    /**
     * Add or replace a vertex. The supplied data object is copied, not held.
     * @param {string|number} id Non-empty vertex id.
     * @param {Object} data Arbitrary vertex payload (e.g. latitude/longitude).
     * @returns {void}
     */
    addVertex(id, data) {
        const key = this.validateId(id);
        const payload = data === null || data === undefined ? {} : data;

        this.verticesById[key] = {id: key, data: this.copyData(payload)};

        if (!this.edgesById[key]) {
            this.edgesById[key] = [];
        }
    }

    /**
     * Add a weighted edge. weights must be finite and non-negative.
     * @param {string|number} from Source vertex id.
     * @param {string|number} to Target vertex id.
     * @param {number} weight Non-negative edge weight.
     * @param {Object} options Pass { bidirectional: true } to add the reverse.
     * @returns {void}
     */
    addEdge(from, to, weight, options) {
        const fromKey = this.validateId(from);
        const toKey = this.validateId(to);
        const settings = options === null || options === undefined ? {} : options;

        if (!this.hasVertex(fromKey)) {
            throw new Error("Graph.addEdge: unknown source vertex '" + fromKey + "'.");
        }

        if (!this.hasVertex(toKey)) {
            throw new Error("Graph.addEdge: unknown target vertex '" + toKey + "'.");
        }

        if (typeof weight !== "number" || !isFinite(weight) || weight < 0) {
            throw new Error("Graph.addEdge: weight must be a finite number >= 0.");
        }

        const edge = {from: fromKey, to: toKey, weight: weight};

        this.edgesById[fromKey].push(edge);
        this.edgeList.push(edge);

        if (settings.bidirectional === true) {
            const reverse = {from: toKey, to: fromKey, weight: weight};

            this.edgesById[toKey].push(reverse);
            this.edgeList.push(reverse);
        }
    }

    /**
     * Look up a vertex by id.
     * @param {string|number} id Vertex id.
     * @returns {Object|null} A copy of { id, data }, or null when absent.
     */
    getVertex(id) {
        const key = String(id);
        const vertex = this.verticesById[key];

        if (!vertex) {
            return null;
        }

        return {id: vertex.id, data: this.copyData(vertex.data)};
    }

    /**
     * Get outgoing edges for a vertex.
     * @param {string|number} id Vertex id.
     * @returns {Array} Copies of the outgoing edge objects.
     */
    getNeighbors(id) {
        const key = String(id);
        const edges = this.edgesById[key] || [];
        const result = [];

        for (let index = 0; index < edges.length; index++) {
            const edge = edges[index];
            result.push({from: edge.from, to: edge.to, weight: edge.weight});
        }

        return result;
    }

    /**
     * Whether a vertex exists.
     * @param {string|number} id Vertex id.
     * @returns {boolean}
     */
    hasVertex(id) {
        return Object.prototype.hasOwnProperty.call(
            this.verticesById,
            String(id)
        );
    }

    /**
     * All vertices as copies.
     * @returns {Array} Array of { id, data } objects.
     */
    vertices() {
        const result = [];

        for (const key in this.verticesById) {
            if (Object.prototype.hasOwnProperty.call(this.verticesById, key)) {
                const vertex = this.verticesById[key];
                result.push({id: vertex.id, data: this.copyData(vertex.data)});
            }
        }

        return result;
    }

    /**
     * All edges as copies.
     * @returns {Array} Array of { from, to, weight } objects.
     */
    edges() {
        const result = [];

        for (let index = 0; index < this.edgeList.length; index++) {
            const edge = this.edgeList[index];
            result.push({from: edge.from, to: edge.to, weight: edge.weight});
        }

        return result;
    }

    /**
     * Validate and normalise a vertex id.
     * @param {string|number} id Candidate id.
     * @returns {string} The normalised non-empty string id.
     */
    validateId(id) {
        if (id === null || id === undefined || String(id).length === 0) {
            throw new Error("Graph: vertex id must be a non-empty value.");
        }

        return String(id);
    }

    /**
     * Copy a payload so callers cannot mutate stored vertex data.
     * @param {Object} data Source payload.
     * @returns {Object} Shallow copy of the payload.
     */
    copyData(data) {
        if (typeof data !== "object") {
            return data;
        }

        const copy = {};

        for (const key in data) {
            if (Object.prototype.hasOwnProperty.call(data, key)) {
                copy[key] = data[key];
            }
        }

        return copy;
    }
}
