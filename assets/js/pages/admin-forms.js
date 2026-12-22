/*
| Generic modal forms (drivers, vehicles, users):
|   <button data-new-form="form-id">                     open empty form
|   <button data-fill-form="form-id" data-record='{..}'> open form filled from JSON
| Fields with data-only="new" / "edit" show only in that mode.
*/
document.addEventListener("DOMContentLoaded", function () {

    function setMode(form, mode) {
        const onlyFields = form.querySelectorAll("[data-only]");

        for (let index = 0; index < onlyFields.length; index++) {
            const field = onlyFields[index];
            const visible = field.getAttribute("data-only") === mode;
            field.classList.toggle("hidden", !visible);

            const input = field.querySelector("input");

            if (input && input.type === "password") {
                input.required = visible;
            }
        }

        const title = form.querySelector("[data-form-title]");

        if (title) {
            title.textContent = title.getAttribute(mode === "edit" ? "data-edit-title" : "data-new-title");
        }
    }

    function openForm(formId, record) {
        const form = document.getElementById(formId);

        if (!form) {
            return;
        }

        const csrf = form.querySelector('input[name="csrf_token"]').value;
        const action = form.querySelector('input[name="action"]');
        const actionValue = action ? action.value : null;
        form.reset();
        form.querySelector('input[name="csrf_token"]').value = csrf;

        if (action) {
            action.value = actionValue;
        }

        const idFields = form.querySelectorAll('input[type="hidden"][name$="_id"]');

        for (let index = 0; index < idFields.length; index++) {
            idFields[index].value = "0";
        }

        if (record) {
            for (const key in record) {
                const field = form.elements[key];

                if (field) {
                    field.value = record[key] === null ? "" : record[key];
                }
            }
        }

        setMode(form, record ? "edit" : "new");
        document.getElementById(form.getAttribute("data-modal")).showModal();
    }

    document.addEventListener("click", function (event) {
        const newButton = event.target.closest("[data-new-form]");
        const fillButton = event.target.closest("[data-fill-form]");

        if (newButton) {
            openForm(newButton.getAttribute("data-new-form"), null);
        }

        if (fillButton) {
            openForm(fillButton.getAttribute("data-fill-form"), JSON.parse(fillButton.getAttribute("data-record")));
        }
    });
});
