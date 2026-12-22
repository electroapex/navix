/*
|--------------------------------------------------------------------------
| NAVIX ALGORITHMS - MIN HEAP
|--------------------------------------------------------------------------
| Binary min-heap with stable priority ties. Loaded as a classic script;
| no modules, no bundler, no dependencies.
*/

/**
 * Binary min-heap. Equal priorities are returned in insertion order.
 * Insert and extract are O(log n); peek is O(1).
 */
class MinHeap {
    /**
     * @param {Function|null} compare Optional priority comparator.
     *   Called as compare(priorityA, priorityB); negative means A comes first.
     *   Defaults to ascending numeric comparison.
     */
    constructor(compare) {
        if (typeof compare === "function") {
            this.compare = compare;
        } else {
            this.compare = function (a, b) {
                return a - b;
            };
        }

        this.items = [];
        this.sequence = 0;
    }

    /**
     * Insert a value with a priority. O(log n).
     * @param {*} value The value to store.
     * @param {number} priority Lower values are extracted first.
     * @returns {void}
     */
    insert(value, priority) {
        const entry = {
            value: value,
            priority: priority,
            order: this.sequence
        };

        this.sequence = this.sequence + 1;
        this.items.push(entry);
        this.bubbleUp(this.items.length - 1);
    }

    /**
     * Remove and return the value with the lowest priority. O(log n).
     * @returns {*} The smallest value, or null when the heap is empty.
     */
    extractMin() {
        if (this.isEmpty()) {
            return null;
        }

        const minimum = this.items[0].value;
        const last = this.items.pop();

        if (!this.isEmpty()) {
            this.items[0] = last;
            this.bubbleDown(0);
        }

        return minimum;
    }

    /**
     * Return the lowest-priority value without removing it. O(1).
     * @returns {*} The smallest value, or null when the heap is empty.
     */
    peek() {
        if (this.isEmpty()) {
            return null;
        }

        return this.items[0].value;
    }

    /**
     * Whether the heap holds no entries. O(1).
     * @returns {boolean}
     */
    isEmpty() {
        return this.items.length === 0;
    }

    /**
     * Number of stored entries. O(1).
     * @returns {number}
     */
    size() {
        return this.items.length;
    }

    /**
     * Remove every entry. O(1).
     * @returns {void}
     */
    clear() {
        this.items = [];
        this.sequence = 0;
    }

    /**
     * Compare two entries, breaking priority ties by insertion order.
     * @param {Object} left Entry on the left.
     * @param {Object} right Entry on the right.
     * @returns {number} Negative when left sorts first.
     */
    compareEntries(left, right) {
        const byPriority = this.compare(left.priority, right.priority);

        if (byPriority < 0) {
            return -1;
        }

        if (byPriority > 0) {
            return 1;
        }

        if (left.order < right.order) {
            return -1;
        }

        if (left.order > right.order) {
            return 1;
        }

        return 0;
    }

    /**
     * Restore heap order upwards from an index. O(log n).
     * @param {number} index Index to move.
     * @returns {void}
     */
    bubbleUp(index) {
        let child = index;

        while (child > 0) {
            const parent = Math.floor((child - 1) / 2);

            if (this.compareEntries(this.items[child], this.items[parent]) >= 0) {
                break;
            }

            this.swap(child, parent);
            child = parent;
        }
    }

    /**
     * Restore heap order downwards from an index. O(log n).
     * @param {number} index Index to move.
     * @returns {void}
     */
    bubbleDown(index) {
        let parent = index;
        const size = this.items.length;

        while (true) {
            const left = 2 * parent + 1;
            const right = 2 * parent + 2;
            let smallest = parent;

            if (
                left < size &&
                this.compareEntries(this.items[left], this.items[smallest]) < 0
            ) {
                smallest = left;
            }

            if (
                right < size &&
                this.compareEntries(this.items[right], this.items[smallest]) < 0
            ) {
                smallest = right;
            }

            if (smallest === parent) {
                break;
            }

            this.swap(parent, smallest);
            parent = smallest;
        }
    }

    /**
     * Swap two entries in the backing array. O(1).
     * @param {number} first First index.
     * @param {number} second Second index.
     * @returns {void}
     */
    swap(first, second) {
        const temporary = this.items[first];
        this.items[first] = this.items[second];
        this.items[second] = temporary;
    }
}
