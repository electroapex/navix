/*
|--------------------------------------------------------------------------
| NAVIX ALGORITHMS - QUEUE
|--------------------------------------------------------------------------
| Simple FIFO queue with O(1) enqueue and dequeue.
*/

/**
 * First-in-first-out queue backed by an array and a head offset.
 * Enqueue, dequeue, peek, size and isEmpty are all O(1).
 */
class Queue {
    /**
     * Create an empty queue.
     */
    constructor() {
        this.items = [];
        this.head = 0;
    }

    /**
     * Add an item to the back of the queue. O(1).
     * @param {*} item The item to add.
     * @returns {void}
     */
    enqueue(item) {
        this.items.push(item);
    }

    /**
     * Remove and return the front item. O(1).
     * @returns {*} The oldest item, or null when the queue is empty.
     */
    dequeue() {
        if (this.isEmpty()) {
            return null;
        }

        const item = this.items[this.head];
        this.head = this.head + 1;

        if (this.head > 32 && this.head * 2 > this.items.length) {
            this.items = this.items.slice(this.head);
            this.head = 0;
        }

        return item;
    }

    /**
     * Return the front item without removing it. O(1).
     * @returns {*} The oldest item, or null when the queue is empty.
     */
    peek() {
        if (this.isEmpty()) {
            return null;
        }

        return this.items[this.head];
    }

    /**
     * Whether the queue holds no items. O(1).
     * @returns {boolean}
     */
    isEmpty() {
        return this.size() === 0;
    }

    /**
     * Number of items currently in the queue. O(1).
     * @returns {number}
     */
    size() {
        return this.items.length - this.head;
    }

    /**
     * Remove every item. O(1).
     * @returns {void}
     */
    clear() {
        this.items = [];
        this.head = 0;
    }
}
