/*
|--------------------------------------------------------------------------
| NAVIX CUSTOM DROPDOWN
|--------------------------------------------------------------------------
| Replaces every native <select> with an accessible listbox. The original
| select stays in the form (visually hidden) so its name, value, required
| validation and change handlers keep working. Everything runs once the page
| has loaded.
*/

document.addEventListener("DOMContentLoaded", function () {
    let openWidget = null;
    let keyTime = 0;

    /*
    |---- BUILD A WIDGET ----|
    */

    /* Return the option elements of a native select. */
    function getOptions(select) {
        const result = [];

        for (let index = 0; index < select.options.length; index++) {
            result.push(select.options[index]);
        }

        return result;
    }

    /* Build the custom widget around one native select. */
    function createDropdown(select) {
        const wrapper = document.createElement("div");
        const button = document.createElement("button");
        const list = document.createElement("div");
        const options = getOptions(select);
        const selectedIndex = select.selectedIndex;

        wrapper.className = "custom-select";
        button.type = "button";
        button.className = "custom-select__button";
        button.setAttribute("aria-haspopup", "listbox");
        button.setAttribute("aria-expanded", "false");

        list.className = "custom-select__list";
        list.setAttribute("role", "listbox");
        list.setAttribute("aria-label", select.getAttribute("aria-label") || "");
        list.hidden = true;

        for (let index = 0; index < options.length; index++) {
            const option = options[index];
            const item = document.createElement("div");

            item.className = "custom-select__option";
            item.setAttribute("role", "option");
            item.dataset.index = String(index);
            item.dataset.value = option.value;
            item.textContent = option.text;

            if (option.dataset.capacity) {
                item.dataset.capacity = option.dataset.capacity;
            }

            if (index === selectedIndex) {
                item.classList.add("is-selected");
                item.setAttribute("aria-selected", "true");
                button.textContent = option.text;
            } else {
                item.setAttribute("aria-selected", "false");
            }

            list.appendChild(item);
        }

        select.classList.add("is-native-hidden");
        select.setAttribute("aria-hidden", "true");
        select.tabIndex = -1;

        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        wrapper.appendChild(button);
        wrapper.appendChild(list);

        button.addEventListener("click", function () {
            // Enter/Space generate a click after the keydown handler already
            // toggled the list; ignore that synthetic click.
            if (Date.now() - keyTime < 600) {
                return;
            }

            toggleDropdown(wrapper);
        });

        const items = list.querySelectorAll(".custom-select__option");

        for (let index = 0; index < items.length; index++) {
            items[index].addEventListener("click", function () {
                choose(wrapper, Number(this.dataset.index));
            });
        }

        button.addEventListener("keydown", function (event) {
            onKeyDown(event, wrapper);
        });

        select.addEventListener("change", function () {
            syncFromNative(wrapper);
        });

        /*
         * A visually hidden, required native select cannot receive keyboard
         * focus, so the browser's own validation message is invisible. Focus
         * the visible button instead and open the list.
         */
        select.addEventListener("invalid", function () {
            setOpen(wrapper, true);
            button.focus();
        });
    }

    /*
    |---- POSITIONING ----|
    */

    /*
     * The list is absolutely positioned by CSS, but many of our panels use
     * overflow:hidden / overflow-x:auto. An absolutely positioned child is
     * clipped by those ancestors, so the options disappear. Position the list
     * relative to the viewport while it is open instead.
     */
    function positionList(wrapper) {
        const button = wrapper.querySelector(".custom-select__button");
        const list = wrapper.querySelector(".custom-select__list");

        if (!button || !list) {
            return;
        }

        const rect = button.getBoundingClientRect();

        list.style.position = "fixed";
        list.style.top = (rect.bottom + 4) + "px";
        list.style.left = rect.left + "px";
        list.style.width = rect.width + "px";
        list.style.right = "auto";
        list.style.maxHeight = "260px";
    }

    /*
    |---- OPEN AND CLOSE ----|
    */

    /* Open or close a dropdown. */
    function setOpen(wrapper, open) {
        const button = wrapper.querySelector(".custom-select__button");
        const list = wrapper.querySelector(".custom-select__list");

        if (!button || !list) {
            return;
        }

        list.hidden = !open;
        wrapper.classList.toggle("is-open", open);
        button.setAttribute("aria-expanded", String(open));

        if (open) {
            closeAll(wrapper);
            positionList(wrapper);
            openWidget = wrapper;
        } else if (openWidget === wrapper) {
            openWidget = null;
        }
    }

    /* Toggle a dropdown. */
    function toggleDropdown(wrapper) {
        const isOpen = wrapper.classList.contains("is-open");

        setOpen(wrapper, !isOpen);
    }

    /* Close every open dropdown except the given one. */
    function closeAll(except) {
        const widgets = document.querySelectorAll(".custom-select");

        for (let index = 0; index < widgets.length; index++) {
            if (widgets[index] !== except) {
                setOpen(widgets[index], false);
            }
        }
    }

    /*
    |---- CHOOSING AN OPTION ----|
    */

    /* Choose an option by index and update the native select. */
    function choose(wrapper, index) {
        const select = wrapper.querySelector("select");
        const items = wrapper.querySelectorAll(".custom-select__option");
        const button = wrapper.querySelector(".custom-select__button");

        if (!select || !items[index] || !button) {
            return;
        }

        select.selectedIndex = index;
        button.textContent = items[index].textContent;

        for (let itemIndex = 0; itemIndex < items.length; itemIndex++) {
            const isSelected = itemIndex === index;

            items[itemIndex].classList.toggle("is-selected", isSelected);
            items[itemIndex].setAttribute("aria-selected", String(isSelected));
        }

        setOpen(wrapper, false);
        select.dispatchEvent(new Event("change", { bubbles: true }));
    }

    /* Sync the visible label from the native select's current value. */
    function syncFromNative(wrapper) {
        const select = wrapper.querySelector("select");
        const button = wrapper.querySelector(".custom-select__button");
        const items = wrapper.querySelectorAll(".custom-select__option");

        if (!select || !button) {
            return;
        }

        for (let index = 0; index < items.length; index++) {
            const isSelected = items[index].dataset.value === select.value;

            items[index].classList.toggle("is-selected", isSelected);
            items[index].setAttribute("aria-selected", String(isSelected));

            if (isSelected) {
                button.textContent = items[index].textContent;
            }
        }
    }

    /*
    |---- KEYBOARD ----|
    */

    /* Keyboard support for the custom dropdown. */
    function onKeyDown(event, wrapper) {
        const items = wrapper.querySelectorAll(".custom-select__option");
        const isOpen = wrapper.classList.contains("is-open");

        if (event.key === "Escape") {
            setOpen(wrapper, false);
            return;
        }

        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();

            if (!isOpen) {
                setOpen(wrapper, true);
                return;
            }

            let current = -1;

            for (let index = 0; index < items.length; index++) {
                if (items[index].classList.contains("is-selected")) {
                    current = index;
                    break;
                }
            }

            const step = event.key === "ArrowDown" ? 1 : -1;
            const next = Math.min(items.length - 1, Math.max(0, current + step));

            choose(wrapper, next);
            return;
        }

        if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            keyTime = Date.now();

            if (isOpen) {
                const selected = wrapper.querySelector(".custom-select__option.is-selected");

                if (selected) {
                    choose(wrapper, Number(selected.dataset.index));
                }
            } else {
                setOpen(wrapper, true);
            }
        }
    }

    /*
    |---- START ----|
    */

    /* Close open widgets when the user clicks elsewhere. */
    function onDocumentClick(event) {
        if (openWidget && !openWidget.contains(event.target)) {
            setOpen(openWidget, false);
        }
    }

    const selects = document.querySelectorAll("select:not(.is-native-hidden)");

    for (let index = 0; index < selects.length; index++) {
        createDropdown(selects[index]);
    }

    document.addEventListener("click", onDocumentClick);

    /*
     * The list is viewport-positioned, so a scroll or resize would leave it
     * stranded away from its button. Close it instead — the user can reopen
     * it in one click with the correct position.
     */
    window.addEventListener("scroll", function () {
        if (openWidget) {
            setOpen(openWidget, false);
        }
    }, true);

    window.addEventListener("resize", function () {
        if (openWidget) {
            setOpen(openWidget, false);
        }
    });
});
