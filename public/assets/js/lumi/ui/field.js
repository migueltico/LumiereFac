/**
 * Lumi · Campo de formulario
 * ------------------------------------------------------------------
 *   const form = createForm({ nombre: '' }, { nombre: { required: true } });
 *
 *   <lumi-field .form=${form} name="nombre" label="Nombre" required></lumi-field>
 *
 * Tipos: text, email, password, number, date, select (con .options),
 * textarea (con rows) y checkbox.
 */

import { defineComponent } from '../element.js';
import { html, when, repeat, classMap } from '../index.js';

defineComponent('lumi-field', {
  props: {
    form: null,
    name: { type: String, default: '' },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    placeholder: { type: String, default: '' },
    help: { type: String, default: '' },
    options: { type: Array, default: [] },
    rows: { type: Number, default: 3 },
    required: { type: Boolean, default: false },
  },

  template() {
    const form = this.props.form;
    const name = this.props.name;
    const valor = form ? form.values[name] : '';
    const error = form ? form.errors[name] : '';
    const id = `lumi-field-${name || 'campo'}`;

    const alEscribir = (event) => {
      if (form) form.set(name, event.target.value);
    };
    const alSalir = () => {
      if (form) form.blur(name)();
    };

    const control = () => {
      const tipo = this.props.type;

      if (tipo === 'textarea') {
        return html`<textarea
          class="form-control"
          id=${id}
          rows=${this.props.rows}
          placeholder=${this.props.placeholder}
          .value=${valor}
          @input=${alEscribir}
          @blur=${alSalir}
        ></textarea>`;
      }

      if (tipo === 'select') {
        return html`<select class="form-control" id=${id} @change=${alEscribir} @blur=${alSalir}>
          ${repeat(
            this.props.options,
            (opcion) => (typeof opcion === 'string' ? opcion : opcion.value),
            (opcion) => {
              const value = typeof opcion === 'string' ? opcion : opcion.value;
              const label = typeof opcion === 'string' ? opcion : opcion.label ?? opcion.value;
              return html`<option value=${value} ?selected=${value === valor}>${label}</option>`;
            }
          )}
        </select>`;
      }

      if (tipo === 'checkbox') {
        return html`<div class="form-check">
          <input
            class="form-check-input"
            type="checkbox"
            id=${id}
            .checked=${Boolean(valor)}
            @change=${(event) => {
              if (form) form.set(name, event.target.checked);
            }}
            @blur=${alSalir}
          />
          ${this.props.placeholder
            ? html`<label class="form-check-label" for=${id}>${this.props.placeholder}</label>`
            : ''}
        </div>`;
      }

      return html`<input
        class="form-control"
        type=${tipo}
        id=${id}
        placeholder=${this.props.placeholder}
        .value=${valor}
        @input=${alEscribir}
        @blur=${alSalir}
      />`;
    };

    return html`
      <div class=${classMap({ 'form-group': true, 'lumi-field': true, 'lumi-field-error': Boolean(error) })}>
        ${this.props.label
          ? html`<label class="small text-muted" for=${id}>
              ${this.props.label}${this.props.required ? ' *' : ''}
            </label>`
          : ''}
        ${control()}
        ${when(error, () => html`<small class="text-danger d-block">${error}</small>`)}
        ${when(
          this.props.help && !error,
          () => html`<small class="text-muted d-block">${this.props.help}</small>`
        )}
      </div>`;
  },
});
