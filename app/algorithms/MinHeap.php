<?php

/*
|--------------------------------------------------------------------------
| ALGORITHM 1 - BINARY MIN-HEAP (priority queue)
|--------------------------------------------------------------------------
| Stores [priority, value] pairs in an array laid out as a complete binary
| tree. The smallest priority is always at index 0.
|   push()  O(log n)   - add at the end, then "bubble up"
|   pop()   O(log n)   - take the root, move the last item up, "sink down"
| Dijkstra and A* both use this heap to always expand the cheapest node next.
*/

class MinHeap
{
    private $items = [];
    private $counter = 0;      // insertion order, keeps equal priorities stable

    public $pushCount = 0;     // statistics shown in the Algorithm Lab
    public $popCount = 0;

    /**
     * Add a value with a numeric priority.
     */
    public function push($priority, $value)
    {
        $this->items[] = [$priority, $this->counter, $value];
        $this->counter++;
        $this->pushCount++;

        $this->bubbleUp(count($this->items) - 1);
    }

    /**
     * Remove and return [priority, value] with the smallest priority.
     */
    public function pop()
    {
        $size = count($this->items);

        if ($size === 0) {
            return null;
        }

        $root = $this->items[0];
        $last = array_pop($this->items);

        if ($size > 1) {
            $this->items[0] = $last;
            $this->sinkDown(0);
        }

        $this->popCount++;

        return [$root[0], $root[2]];
    }

    public function isEmpty()
    {
        return count($this->items) === 0;
    }

    public function size()
    {
        return count($this->items);
    }

    /**
     * a comes before b when its priority is lower (ties: inserted first).
     */
    private function isLess($indexA, $indexB)
    {
        $a = $this->items[$indexA];
        $b = $this->items[$indexB];

        if ($a[0] < $b[0]) {
            return true;
        }

        if ($a[0] > $b[0]) {
            return false;
        }

        return $a[1] < $b[1];
    }

    private function swap($indexA, $indexB)
    {
        $temporary = $this->items[$indexA];
        $this->items[$indexA] = $this->items[$indexB];
        $this->items[$indexB] = $temporary;
    }

    private function bubbleUp($index)
    {
        while ($index > 0) {
            $parent = intdiv($index - 1, 2);

            if ($this->isLess($index, $parent)) {
                $this->swap($index, $parent);
                $index = $parent;
            } else {
                break;
            }
        }
    }

    private function sinkDown($index)
    {
        $size = count($this->items);

        while (true) {
            $left = 2 * $index + 1;
            $right = 2 * $index + 2;
            $smallest = $index;

            if ($left < $size && $this->isLess($left, $smallest)) {
                $smallest = $left;
            }

            if ($right < $size && $this->isLess($right, $smallest)) {
                $smallest = $right;
            }

            if ($smallest === $index) {
                break;
            }

            $this->swap($index, $smallest);
            $index = $smallest;
        }
    }
}
