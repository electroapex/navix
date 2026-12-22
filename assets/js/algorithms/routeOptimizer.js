/*
|--------------------------------------------------------------------------
| NAVIX ALGORITHMS - ROUTE OPTIMIZER
|--------------------------------------------------------------------------
| Deterministic nearest-neighbour + 2-opt ordering over straight-line
| (haversine) distances only. No road network, traffic, travel time or ETA.
| This class is not wired into any UI yet.
*/

/**
 * Builds a complete straight-line graph from stops and optimises their order.
 * Every reported distance is a STRAIGHT-LINE ESTIMATE in kilometres.
 */
class RouteOptimizer {
    /**
     * @param {Object} options Optional settings: straightLineOnly (default true)
     *   and depotId (default null). Only straight-line distances are supported.
     */
    constructor(options) {
        const settings = options === null || options === undefined ? {} : options;

        this.straightLineOnly =
            settings.straightLineOnly === undefined
                ? true
                : settings.straightLineOnly === true;

        this.depotId =
            settings.depotId === null || settings.depotId === undefined
                ? null
                : String(settings.depotId);
    }

    /**
     * Straight-line distance between two stops. O(1).
     * @param {Object} a Stop with numeric latitude and longitude.
     * @param {Object} b Stop with numeric latitude and longitude.
     * @returns {number} Haversine distance in kilometres.
     */
    distanceKm(a, b) {
        this.requireCoordinates(a, "a");
        this.requireCoordinates(b, "b");

        return haversineKm(
            a.latitude,
            a.longitude,
            b.latitude,
            b.longitude
        );
    }

    /**
     * Build a complete weighted graph where every edge is a straight-line
     * distance. O(n^2) in the number of stops.
     * @param {Array} stops Array of { id, address, latitude, longitude }.
     * @returns {Graph} Complete undirected graph keyed by string stop id.
     */
    buildGraphFromStops(stops) {
        this.requireStopArray(stops);

        const graph = new Graph();
        const ids = [];

        for (let index = 0; index < stops.length; index++) {
            const stop = stops[index];
            const id = this.requireStopId(stop, index);

            this.requireCoordinates(stop, "stops[" + index + "]");

            graph.addVertex(id, {
                id: id,
                address: stop.address === undefined ? "" : stop.address,
                latitude: stop.latitude,
                longitude: stop.longitude
            });

            ids.push(id);
        }

        for (let first = 0; first < ids.length; first++) {
            for (let second = first + 1; second < ids.length; second++) {
                const from = graph.getVertex(ids[first]).data;
                const to = graph.getVertex(ids[second]).data;
                const weight = this.distanceKm(from, to);

                graph.addEdge(ids[first], ids[second], weight, {
                    bidirectional: true
                });
            }
        }

        return graph;
    }

    /**
     * Deterministically order the stops starting from the depot.
     * O(n^3) worst case because 2-opt restarts after every accepted swap.
     * @param {Array} stops Array of { id, address, latitude, longitude }.
     * @param {Object} depotStop Optional depot stop; defaults to options.depotId
     *   or the first stop.
     * @returns {Object} { order, legs, totalStraightLineKm, method, note }.
     */
    optimize(stops, depotStop) {
        this.requireStopArray(stops);

        const resultNote = "straight-line estimates, not road distances";
        const empty = {
            order: [],
            legs: [],
            totalStraightLineKm: 0,
            method: "nearest-neighbour+2-opt",
            note: resultNote
        };

        if (stops.length === 0) {
            return empty;
        }

        const stopsById = {};

        for (let index = 0; index < stops.length; index++) {
            const stop = stops[index];
            const id = this.requireStopId(stop, index);

            this.requireCoordinates(stop, "stops[" + index + "]");

            if (Object.prototype.hasOwnProperty.call(stopsById, id)) {
                throw new Error(
                    "RouteOptimizer: duplicate stop id '" + id + "'."
                );
            }

            stopsById[id] = {
                id: id,
                address: stop.address === undefined ? "" : stop.address,
                latitude: stop.latitude,
                longitude: stop.longitude
            };
        }

        const depotId = this.resolveDepotId(stops, depotStop, stopsById);

        // A single stop is a valid route with no legs to travel.
        if (stops.length === 1) {
            return {
                order: [depotId],
                legs: [],
                totalStraightLineKm: 0,
                method: "nearest-neighbour+2-opt",
                note: resultNote
            };
        }

        const remaining = [];

        for (let index = 0; index < stops.length; index++) {
            const id = String(stops[index].id);

            if (id !== depotId) {
                remaining.push(stopsById[id]);
            }
        }

        let order = this.nearestNeighbour(stopsById[depotId], remaining);
        order = this.improveWithTwoOpt(stopsById[depotId], stopsById, order);

        const legs = this.buildLegs(stopsById[depotId], stopsById, order);
        let total = 0;

        for (let legIndex = 0; legIndex < legs.length; legIndex++) {
            total = total + legs[legIndex].straightLineKm;
        }

        return {
            order: order,
            legs: legs,
            totalStraightLineKm: total,
            method: "nearest-neighbour+2-opt",
            note: resultNote
        };
    }

    /**
     * Pick the nearest unvisited stop at each step, breaking ties by lowest id.
     * @param {Object} depot The starting stop.
     * @param {Array} remaining Copy of the stops still to visit.
     * @returns {Array} Stop ids in visit order.
     */
    nearestNeighbour(depot, remaining) {
        const order = [];
        let current = depot;

        while (remaining.length > 0) {
            let bestIndex = 0;
            let bestDistance = this.distanceKm(current, remaining[0]);

            for (let index = 1; index < remaining.length; index++) {
                const distance = this.distanceKm(current, remaining[index]);

                if (distance < bestDistance - 1e-12) {
                    bestIndex = index;
                    bestDistance = distance;
                } else if (
                    Math.abs(distance - bestDistance) <= 1e-12 &&
                    this.idLess(remaining[index].id, remaining[bestIndex].id)
                ) {
                    bestIndex = index;
                    bestDistance = distance;
                }
            }

            const chosen = remaining[bestIndex];

            order.push(chosen.id);
            current = chosen;
            remaining.splice(bestIndex, 1);
        }

        return order;
    }

    /**
     * Apply deterministic 2-opt swaps until no improvement is found.
     * @param {Object} depot The fixed starting stop.
     * @param {Object} stopsById Lookup map of stop id to stop.
     * @param {Array} order Current stop-id order.
     * @returns {Array} Improved order (a new array).
     */
    improveWithTwoOpt(depot, stopsById, order) {
        let bestOrder = order.slice();
        let bestDistance = this.routeDistance(depot, stopsById, bestOrder);
        let improved = true;

        while (improved) {
            improved = false;

            for (let first = 1; first < bestOrder.length - 1; first++) {
                for (let second = first + 1; second < bestOrder.length; second++) {
                    const candidate = bestOrder.slice();
                    this.reverseSegment(candidate, first, second);
                    const candidateDistance = this.routeDistance(
                        depot,
                        stopsById,
                        candidate
                    );

                    if (candidateDistance < bestDistance - 1e-12) {
                        bestOrder = candidate;
                        bestDistance = candidateDistance;
                        improved = true;
                        break;
                    }
                }

                if (improved) {
                    break;
                }
            }
        }

        return bestOrder;
    }

    /**
     * Total straight-line length of depot -> order.
     * @param {Object} depot The starting stop.
     * @param {Object} stopsById Lookup map of stop id to stop.
     * @param {Array} order Stop ids in visit order.
     * @returns {number} Total straight-line kilometres.
     */
    routeDistance(depot, stopsById, order) {
        const legs = this.buildLegs(depot, stopsById, order);
        let total = 0;

        for (let index = 0; index < legs.length; index++) {
            total = total + legs[index].straightLineKm;
        }

        return total;
    }

    /**
     * Build the leg list for depot -> ordered stops.
     * @param {Object} depot The starting stop.
     * @param {Object} stopsById Lookup map of stop id to stop.
     * @param {Array} order Stop ids in visit order.
     * @returns {Array} Array of { from, to, straightLineKm }.
     */
    buildLegs(depot, stopsById, order) {
        const legs = [];
        let fromId = depot.id;

        for (let index = 0; index < order.length; index++) {
            const toId = order[index];

            legs.push({
                from: fromId,
                to: toId,
                straightLineKm: this.distanceKm(
                    stopsById[fromId],
                    stopsById[toId]
                )
            });

            fromId = toId;
        }

        return legs;
    }

    /**
     * Reverse an inclusive slice of an array in place.
     * @param {Array} array Array to modify.
     * @param {number} first Start index.
     * @param {number} second End index.
     * @returns {void}
     */
    reverseSegment(array, first, second) {
        while (first < second) {
            const temporary = array[first];
            array[first] = array[second];
            array[second] = temporary;
            first = first + 1;
            second = second - 1;
        }
    }

    /**
     * Compare two ids deterministically.
     * @param {string|number} left First id.
     * @param {string|number} right Second id.
     * @returns {boolean} True when left sorts before right.
     */
    idLess(left, right) {
        return String(left) < String(right);
    }

    /**
     * Work out which stop is the depot.
     * @param {Array} stops Original stop list.
     * @param {Object} depotStop Explicit depot stop, if any.
     * @param {Object} stopsById Lookup map of stop id to stop.
     * @returns {string} Normalised depot id.
     */
    resolveDepotId(stops, depotStop, stopsById) {
        let depotId = null;

        if (depotStop !== null && depotStop !== undefined) {
            depotId = this.requireStopId(depotStop, "depotStop");
        } else if (this.depotId !== null) {
            depotId = this.depotId;
        } else {
            depotId = String(stops[0].id);
        }

        if (!Object.prototype.hasOwnProperty.call(stopsById, depotId)) {
            throw new Error(
                "RouteOptimizer: depot id '" + depotId + "' is not in stops."
            );
        }

        return depotId;
    }

    /**
     * Validate that a value is an array.
     * @param {Array} stops Candidate stop list.
     * @returns {void}
     */
    requireStopArray(stops) {
        if (!Array.isArray(stops)) {
            throw new Error("RouteOptimizer: stops must be an array.");
        }
    }

    /**
     * Validate and normalise a stop id.
     * @param {Object} stop Stop object.
     * @param {string|number} label Index or name for error messages.
     * @returns {string} Normalised id.
     */
    requireStopId(stop, label) {
        if (!stop || stop.id === null || stop.id === undefined) {
            throw new Error(
                "RouteOptimizer: " + label + " must have an id."
            );
        }

        const id = String(stop.id);

        if (id.length === 0) {
            throw new Error(
                "RouteOptimizer: " + label + " must have a non-empty id."
            );
        }

        return id;
    }

    /**
     * Validate numeric coordinates, rejecting missing or invalid values.
     * @param {Object} stop Stop object.
     * @param {string|number} label Index or name for error messages.
     * @returns {void}
     */
    requireCoordinates(stop, label) {
        if (!stop) {
            throw new Error("RouteOptimizer: " + label + " is not a stop.");
        }

        const latitude = stop.latitude;
        const longitude = stop.longitude;

        if (
            typeof latitude !== "number" ||
            !isFinite(latitude) ||
            typeof longitude !== "number" ||
            !isFinite(longitude)
        ) {
            throw new Error(
                "RouteOptimizer: " + label + " needs numeric latitude and longitude."
            );
        }
    }
}
