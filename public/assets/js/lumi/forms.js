/**
 * Lumi · Formularios
 * ------------------------------------------------------------------
 * Estado, validación y envío de un formulario, sin librerías.
 *
 *   const form = createForm(
 *     { nombre: '', email: '' },
 *     { nombre: { required: true, min: 3 }, email: { required: true, email: true } }
 *   );
 *
 *   <input .value=${form.values.nombre} @input=${form.input('nombre')} @blur=${form.blur('nombre')} />
 *   ${when(form.errors.nombre, () => html`<small>${form.errors.nombre}</small>`)}
 *   <button ?disabled=${form.submitting()}>Guardar</button>
 */

import { reactive, computed, signal } from './reactivity.js';

function isEmpty(value) {
  if (value === null || value === undefined) return true;
  if (typeof value === 'string') return value.trim() === '';
  if (Array.isArray(value)) return value.length === 0;
  return false;
}

function checkRule(rule, value, values) {
  if (!rule) return '';
  if (typeof rule === 'function') return rule(value, values) || '';

  if (isEmpty(value)) {
    if (rule.required) return rule.requiredMessage || 'Este campo es obligatorio';
    return '';
  }

  const text = typeof value === 'number' ? value : String(value);

  if (rule.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value))) {
    return rule.emailMessage || 'Correo no válido';
  }

  if (rule.pattern && !rule.pattern.test(String(value))) {
    return rule.patternMessage || 'Formato no válido';
  }

  const size = typeof value === 'number' ? value : text.length;

  if (rule.min !== undefined && size < rule.min) {
    return rule.minMessage || `Debe tener al menos ${rule.min}`;
  }

  if (rule.max !== undefined && size > rule.max) {
    return rule.maxMessage || `Debe tener como máximo ${rule.max}`;
  }

  if (rule.match && values[rule.match] !== value) {
    return rule.matchMessage || 'Los valores no coinciden';
  }

  return '';
}

export function createForm(initial = {}, rules = {}) {
  const snapshot = { ...initial };
  const values = reactive({ ...initial });
  const errors = reactive({});
  const touched = reactive({});
  const [submitting, setSubmitting] = signal(false);
  const [submitted, setSubmitted] = signal(false);
  const [validating, setValidating] = signal(false);

  const valid = computed(() =>
    Object.keys(rules).every((name) => !checkRule(rules[name], values[name], values))
  );

  const isDirty = computed(() =>
    Object.keys(snapshot).some((key) => !Object.is(values[key], snapshot[key]))
  );

  function validateField(name) {
    const message = checkRule(rules[name], values[name], values);
    errors[name] = message;
    return !message;
  }

  function validate() {
    let ok = true;
    for (const name of Object.keys(rules)) {
      touched[name] = true;
      if (!validateField(name)) ok = false;
    }
    return ok;
  }

  function set(name, value) {
    values[name] = value;
    if (touched[name]) validateField(name);
    return value;
  }

  function input(name) {
    return (event) => {
      const target = event.target;
      const value =
        target.type === 'checkbox' ? target.checked : target.type === 'number' ? target.value : target.value;
      set(name, value);
    };
  }

  function blur(name) {
    return () => {
      touched[name] = true;
      validateField(name);
    };
  }

  function reset(nextValues) {
    const base = nextValues || initial;
    for (const key of Object.keys(base)) {
      values[key] = base[key];
      errors[key] = '';
      touched[key] = false;
    }
    setSubmitted(false);
    setSubmitting(false);
    setValidating(false);
  }

  /** Errores que devuelve el servidor: form.setErrors({ email: 'Ya existe' }). */
  function setErrors(mapping = {}) {
    for (const [name, message] of Object.entries(mapping)) errors[name] = message || '';
  }

  function clearErrors() {
    for (const key of Object.keys(errors)) errors[key] = '';
  }

  async function checkAsyncField(name) {
    const rule = rules[name];
    if (!rule || typeof rule !== 'object' || typeof rule.validateAsync !== 'function') return true;

    setValidating(true);
    try {
      const message = (await rule.validateAsync(values[name], values)) || '';
      errors[name] = message;
      return !message;
    } finally {
      setValidating(false);
    }
  }

  async function validateFieldAsync(name) {
    if (!validateField(name)) return false;
    return checkAsyncField(name);
  }

  async function validateAsync() {
    let ok = true;
    for (const name of Object.keys(rules)) {
      touched[name] = true;
      if (!validateField(name)) {
        ok = false;
        continue;
      }
      if (!(await checkAsyncField(name))) ok = false;
    }
    return ok;
  }

  function handleSubmit(onValid) {
    const tieneAsync = Object.keys(rules).some(
      (name) =>
        rules[name] &&
        typeof rules[name] === 'object' &&
        typeof rules[name].validateAsync === 'function'
    );

    return async (event) => {
      if (event && typeof event.preventDefault === 'function') event.preventDefault();
      setSubmitted(true);

      let ok = validate();
      if (ok && tieneAsync) ok = await validateAsync();
      if (!ok) return false;

      setSubmitting(true);
      try {
        return await onValid(values);
      } finally {
        setSubmitting(false);
      }
    };
  }

  return {
    values,
    errors,
    touched,
    submitting,
    submitted,
    validating,
    valid,
    isDirty,
    set,
    input,
    blur,
    validate,
    validateField,
    validateAsync,
    validateFieldAsync,
    setErrors,
    clearErrors,
    reset,
    handleSubmit,
    errorOf: (name) => errors[name],
  };
}
