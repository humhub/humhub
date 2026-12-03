const prefix = "ProseMirror-prompt";

let count = 0;

/**
 * A modal dialog (WCAG 4.1.2, 2.4.3): named by its title, its fields by their labels; the focus stays in it, Escape
 * closes it and the focus returns to where it came from. `options.translate` translates the labels and the buttons.
 * It looks like the other dialogs and forms of HumHub (`UiModal`, `HumHubForm`): Bootstrap's modal with header,
 * body and footer above a backdrop, the fields as a form's (`form-label`, `form-select`, a checkbox before its label).
 *
 * `options.actions` (or `setActions()`, for actions that come later): further buttons `{label, icon, run}` below the
 * fields, e.g. the edit handlers of a file. One applies the dialog like OK, closes it and then runs.
 */
class Promt {
    constructor(options) {
        this.options = options;
        this.id = prefix + '-' + (++count);
        this.returnFocus = document.activeElement;
        this.render();
    }

    translate(text) {
        return this.options.translate ? this.options.translate(text) : text;
    }

    render() {
        $('.ProseMirror-prompt').remove();
        this.$wrapper = $('<div>').addClass(prefix).appendTo($('body'));
        $('<div class="modal-backdrop show">').appendTo(this.$wrapper);
        this.$modal = $('<div class="modal d-block">').attr({role: 'dialog', 'aria-modal': 'true'}).appendTo(this.$wrapper);
        this.buildForm();
        this.initEvents();
        this.initWrapper();
    }

    initWrapper() {
        this.$wrapper.find('select:visible, input[type="text"]:visible, textarea:visible, [contenteditable="true"]:visible').first().focus();
    }

    buildForm() {
        this.$form = $('<form class="modal-content">').appendTo($('<div class="modal-dialog">').appendTo(this.$modal));

        const $header = $('<div class="modal-header">').appendTo(this.$form);
        if (this.options.title) {
            $header.append($('<h5 class="modal-title">').attr('id', this.id + '-title').html(this.options.title));
            this.$modal.attr('aria-labelledby', this.id + '-title');
        }
        $('<button type="button" class="btn-close">').attr('aria-label', this.translate('Close'))
            .on('click', () => this.close()).appendTo($header);

        this.$body = $('<div class="modal-body">').appendTo(this.$form);
        this.buildFormFields();
        this.domFields.forEach(field => {
            this.$body.append(field);
        });

        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.submit();
        });

        this.buildButtons();
    }

    // As a field of a form: its label above it, a checkbox's after the box
    buildFormFields() {
        this.domFields = [];
        for (let name in this.options.fields) {
            let field = this.options.fields[name];
            let input = field.render();
            input.id = input.id || this.id + '-' + name;
            if (field.options.required) {
                // Not `required`: the browser would check the field itself and only on a click on OK
                input.setAttribute('aria-required', 'true');
            }

            const isCheck = input.type === 'checkbox' || input.type === 'radio';
            const $label = $('<label>').attr('for', input.id).addClass(isCheck ? 'form-check-label' : 'form-label')
                .html(this.translate(field.options.label || name));
            const $field = $('<div class="mb-3">').toggleClass('required', !!field.options.required);
            if (isCheck) {
                $field.addClass('form-check').append(input).append($label);
            } else {
                $field.append($label).append(input);
            }
            this.domFields.push($field[0]);
        }
    }

    isOpen() {
        return document.body.contains(this.$wrapper[0]);
    }

    setActions(actions) {
        if (this.$actions) {
            this.$actions.remove();
            this.$actions = null;
        }
        if (!actions || !actions.length) {
            return;
        }

        this.$actions = $('<div>').addClass(prefix + '-actions');
        actions.forEach((action) => {
            const $button = $('<button type="button" class="btn btn-light btn-sm">');
            if (action.icon) {
                $button.append($('<i aria-hidden="true">').addClass('ti ti-' + action.icon), ' ');
            }
            $button.append(document.createTextNode(action.label)).on('click', () => this.submit(action.run));
            this.$actions.append($button);
        });
        this.$body.append(this.$actions);
    }

    buildButtons() {
        this.$buttons = $('<div class="modal-footer">').addClass(prefix + "-buttons");

        $('<button type="button" class="btn btn-light">').addClass(prefix + "-cancel")
            .text(this.translate('Cancel')).appendTo(this.$buttons)
            .on('click', () => this.close());

        $('<button type="submit" class="btn btn-primary">').addClass(prefix + "-submit").text(this.translate('OK')).appendTo(this.$buttons);

        this.$form.append(this.$buttons);
        this.setActions(this.options.actions);
    }

    close() {
        this.$wrapper.remove();

        if (this.returnFocus && document.body.contains(this.returnFocus)) {
            this.returnFocus.focus();
        }
    }

    // Tab and Shift+Tab go round the fields and buttons of the dialog
    trapFocus(e) {
        const focusable = this.$wrapper.find('input, select, textarea, button, [contenteditable="true"]')
            .not('[disabled], [type="hidden"]').toArray();
        if (!focusable.length) {
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }

    // `then`: what runs once the dialog is applied and closed (an action)
    submit(then) {
        let params = this.getValues();
        if (params) {
            this.close();
            this.options.callback(params);
            if (typeof then === 'function') {
                then();
            }
        }
    }

    getValues() {
        let result = Object.create(null);
        let i = 0;

        for (let name in this.options.fields) {
            let field = this.options.fields[name];
            let dom = this.domFields[i++];

            let value = field.read(dom);
            let bad = field.validate(value);

            if (bad) {
                this.reportInvalid(dom, bad);
                return null;
            }
            result[name] = field.clean(value);
        }

        return result;
    }

    /**
     * Shows the error below its field until the field is changed: the field is `aria-invalid` and described by the
     * error, which is said once as an alert, and gets the focus (WCAG 3.3.1, 3.3.2)
     *
     * @param {HTMLElement} dom the field's wrapper
     * @param {string} message
     */
    reportInvalid(dom, message) {
        const input = $(dom).find('input, select, textarea')[0];
        const id = (input ? input.id : this.id) + '-error';
        $(dom).find('.ProseMirror-invalid').remove();

        const msg = document.createElement('div');
        msg.id = id;
        msg.className = 'ProseMirror-invalid invalid-feedback d-block';
        msg.setAttribute('role', 'alert');
        msg.textContent = this.translate(message);
        dom.appendChild(msg);

        if (!input) {
            return;
        }

        $(input).addClass('is-invalid').attr('aria-invalid', 'true').attr('aria-describedby', id).focus()
            .one('input change', () => {
                msg.remove();
                $(input).removeClass('is-invalid').removeAttr('aria-invalid aria-describedby');
            });
    }

    initEvents() {
        this.$form.on("keydown", (e) => {
            if (e.keyCode === 27) {
                // Only this dialog, not a modal it is opened in
                e.preventDefault();
                e.stopPropagation();
                this.close();
            } else if (e.keyCode === 13 && !(e.ctrlKey || e.metaKey || e.shiftKey) && !$(e.target).is('button')) {
                // From a field; a focused button (Cancel, an action) does what it says
                e.preventDefault();
                this.submit();
            } else if (e.keyCode === 9) {
                this.trapFocus(e);
            }
        });

        // A click beside the dialog closes it, as a click on the backdrop of a modal does
        this.$modal.on('mousedown', (e) => {
            if (e.target === this.$modal[0]) {
                this.close();
            }
        });
    }
}

export function openPrompt(options) {
    return new Promt(options);
}

// ::- The type of field that `FieldPrompt` expects to be passed to it.
export class Field {
    // :: (Object)
    // Create a field with the given options. Options support by all
    // field types are:
    //
    // **`value`**`: ?any`
    //   : The starting value for the field.
    //
    // **`label`**`: string`
    //   : The label for the field.
    //
    // **`required`**`: ?bool`
    //   : Whether the field is required.
    //
    // **`validate`**`: ?(any) → ?string`
    //   : A function to validate the given value. Should return an
    //     error message if it is not valid.
    constructor(options) {
        this.options = options
    }

    // render:: (state: EditorState, props: Object) → dom.Node
    // Render the field to the DOM. Should be implemented by all subclasses.

    // :: (dom.Node) → any
    // Read the field's value from its DOM node.
    read(dom) {
        if (dom.value) {
            return dom.value;
        } else {
            return $(dom).find('input, select')[0].value;
        }
    }

    // :: (any) → ?string
    // A field-type-specific validation function.
    validateType(_value) {
    }

    validate(value) {
        if (!value && this.options.required)
            return "Required field";
        return this.validateType(value) || (this.options.validate && this.options.validate(value));
    }

    clean(value) {
        return this.options.clean ? this.options.clean(value) : value;
    }
}

// ::- A field class for single-line text fields.
export class TextField extends Field {
    render() {
        let input = document.createElement("input");
        input.type = "text";
        input.className = 'form-control';
        input.value = this.options.value || "";
        input.autocomplete = "off";
        return input;
    }
}


// ::- A field class for dropdown fields based on a plain `<select>`
// tag. Expects an option `options`, which should be an array of
// `{value: string, label: string}` objects, or a function taking a
// `ProseMirror` instance and returning such an array.
export class SelectField extends Field {
    render() {
        let select = document.createElement("select");
        select.className = 'form-select';

        this.options.options.forEach((o) => {
            let opt = select.appendChild(document.createElement("option"));
            opt.value = o.value;
            opt.selected = o.value === this.options.value;
            opt.label = o.label;
        });
        return select;
    }
}

// ::- A field class for checkbox fields.
export class CheckboxField extends Field {
    render() {
        let input = document.createElement("input");
        input.type = "checkbox";
        input.className = "form-check-input";
        input.checked = !!this.options.value;
        return input;
    }

    read(dom) {
        if (typeof dom.checked !== "undefined") {
            return !!dom.checked;
        }

        let input = $(dom).find('input[type="checkbox"]')[0];
        return !!(input && input.checked);
    }

    clean(value) {
        return !!value;
    }
}
