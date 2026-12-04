/**
 * Componente reutilizable de selección de fechas.
 *
 * Uso:
 *   new FiltroFecha({
 *     root: "#miContenedor",
 *     start: "2026-11-01",
 *     end: "2026-11-30",
 *     mode: "auto" | "rango" | "mes",
 *     onApply: ({start, end, mode}) => {},
 *     onReset: ({start, end, mode}) => {}
 *   });
 *
 * Un solo botón "Aplicar filtro" ejecuta la búsqueda. Los atajos de período
 * y las flechas de mes solo actualizan los valores.
 */
(function () {
	const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Setiembre", "Octubre", "Noviembre", "Diciembre"];

	const iso = (date) => {
		const y = date.getFullYear();
		const m = String(date.getMonth() + 1).padStart(2, "0");
		const d = String(date.getDate()).padStart(2, "0");
		return `${y}-${m}-${d}`;
	};
	// Fecha de hoy en Costa Rica, independientemente de la zona del navegador.
	const hoyCostaRica = () => {
		try {
			const partes = new Intl.DateTimeFormat("en-US", {
				timeZone: "America/Costa_Rica",
				year: "numeric",
				month: "2-digit",
				day: "2-digit",
			}).formatToParts(new Date());
			const valores = {};
			partes.forEach((parte) => { if (parte.type !== "literal") valores[parte.type] = parte.value; });
			if (valores.year && valores.month && valores.day) {
				return `${valores.year}-${valores.month}-${valores.day}`;
			}
		} catch (error) { }
		return iso(new Date());
	};
	const parseIso = (value) => {
		const parts = String(value || "").split("-").map(Number);
		if (parts.length !== 3 || parts.some((n) => !Number.isFinite(n))) return null;
		return new Date(parts[0], parts[1] - 1, parts[2]);
	};
	const lastDay = (year, monthIndex) => new Date(year, monthIndex + 1, 0).getDate();
	const monthName = (year, monthIndex) => `${MESES[monthIndex]} ${year}`;
	const isFullMonth = (start, end) => {
		const a = parseIso(start);
		const b = parseIso(end);
		if (!a || !b) return false;
		return a.getDate() === 1
			&& a.getMonth() === b.getMonth()
			&& a.getFullYear() === b.getFullYear()
			&& b.getDate() === lastDay(b.getFullYear(), b.getMonth());
	};

	class FiltroFecha {
		constructor(options) {
			this.options = Object.assign({
				root: null,
				start: iso(new Date(new Date().getFullYear(), new Date().getMonth(), 1)),
				end: iso(new Date()),
				mode: "auto",
				onApply: null,
				onReset: null,
				labels: {
					rango: "Por rango",
					mes: "Por mes",
					aplicar: "Aplicar filtro",
					restablecer: "Restablecer",
				},
			}, options || {});

			this.root = typeof this.options.root === "string"
				? document.querySelector(this.options.root)
				: this.options.root;
			if (!this.root) throw new Error("FiltroFecha: contenedor no encontrado");

			this.start = this.options.start;
			this.end = this.options.end;
			this.mode = this.options.mode === "auto"
				? (isFullMonth(this.start, this.end) ? "mes" : "rango")
				: this.options.mode;
			this.defaultStart = this.start;
			this.defaultEnd = this.end;
			this.defaultMode = this.mode;

			this.render();
			this.bind();
			this.setMode(this.mode);
			this.setRange(this.start, this.end);
		}

		render() {
			const monthValue = String(this.start || "").slice(0, 7);
			this.root.innerHTML = `
				<div class="ff" data-ff>
					<div class="ff-tabs" role="tablist" aria-label="Tipo de filtro de fecha">
						<button type="button" class="ff-tab" data-ff-mode="rango" role="tab">${this.options.labels.rango}</button>
						<button type="button" class="ff-tab" data-ff-mode="mes" role="tab">${this.options.labels.mes}</button>
					</div>
					<div class="ff-panel" data-ff-panel="rango">
						<div class="ff-campos">
							<label class="ff-campo">
								<span>Desde</span>
								<input type="date" class="form-control form-control-sm" data-ff-start>
							</label>
							<span class="ff-separador">hasta</span>
							<label class="ff-campo">
								<span>Hasta</span>
								<input type="date" class="form-control form-control-sm" data-ff-end>
							</label>
						</div>
						<div class="ff-presets">
							<button type="button" class="btn btn-outline-secondary btn-sm" data-ff-preset="hoy">Hoy</button>
							<button type="button" class="btn btn-outline-secondary btn-sm" data-ff-preset="mes-actual">Este mes</button>
							<button type="button" class="btn btn-outline-secondary btn-sm" data-ff-preset="mes-anterior">Mes anterior</button>
						</div>
					</div>
					<div class="ff-panel d-none" data-ff-panel="mes">
						<div class="ff-mes-control">
							<button type="button" class="btn btn-outline-secondary btn-sm" data-ff-prev aria-label="Mes anterior">‹</button>
							<input type="month" class="form-control form-control-sm" data-ff-month value="${monthValue}">
							<button type="button" class="btn btn-outline-secondary btn-sm" data-ff-next aria-label="Mes siguiente">›</button>
						</div>
						<span class="ff-mes-nombre" data-ff-month-name></span>
					</div>
					<div class="ff-pie">
						<button type="button" class="btn btn-primary btn-sm" data-ff-apply>
							<i class="bi bi-funnel"></i> ${this.options.labels.aplicar}
						</button>
						<button type="button" class="btn btn-link btn-sm" data-ff-reset>${this.options.labels.restablecer}</button>
						<span class="ff-ayuda" data-ff-hint>Elegí un rango o un mes y luego aplicá el filtro.</span>
					</div>
				</div>`;

			this.el = {
				tabs: Array.from(this.root.querySelectorAll("[data-ff-mode]")),
				panels: {
					rango: this.root.querySelector('[data-ff-panel="rango"]'),
					mes: this.root.querySelector('[data-ff-panel="mes"]'),
				},
				start: this.root.querySelector("[data-ff-start]"),
				end: this.root.querySelector("[data-ff-end]"),
				month: this.root.querySelector("[data-ff-month]"),
				monthName: this.root.querySelector("[data-ff-month-name]"),
				hint: this.root.querySelector("[data-ff-hint]"),
				apply: this.root.querySelector("[data-ff-apply]"),
				reset: this.root.querySelector("[data-ff-reset]"),
				prev: this.root.querySelector("[data-ff-prev]"),
				next: this.root.querySelector("[data-ff-next]"),
				presets: Array.from(this.root.querySelectorAll("[data-ff-preset]")),
			};
		}

		bind() {
			this.el.tabs.forEach((tab) => {
				tab.addEventListener("click", () => this.setMode(tab.dataset.ffMode));
			});
			this.el.start.addEventListener("change", () => {
				this.start = this.el.start.value;
			});
			this.el.end.addEventListener("change", () => {
				this.end = this.el.end.value;
			});
			this.el.month.addEventListener("change", () => {
				this.syncMonthLabel();
			});
			this.el.prev.addEventListener("click", () => this.moveMonth(-1));
			this.el.next.addEventListener("click", () => this.moveMonth(1));
			this.el.presets.forEach((preset) => {
				preset.addEventListener("click", () => this.applyPreset(preset.dataset.ffPreset));
			});
			this.el.apply.addEventListener("click", () => this.apply());
			this.el.reset.addEventListener("click", () => this.reset());
		}

		setMode(mode) {
			if (!mode) return;
			this.mode = mode;
			this.el.tabs.forEach((tab) => {
				const activo = tab.dataset.ffMode === mode;
				tab.classList.toggle("activo", activo);
				tab.setAttribute("aria-selected", activo ? "true" : "false");
			});
			Object.keys(this.el.panels).forEach((key) => {
				this.el.panels[key].classList.toggle("d-none", key !== mode);
			});
			if (mode === "mes") {
				this.syncMonthLabel();
			}
			this.limpiarAviso();
		}

		setRange(start, end) {
			if (start) this.start = start;
			if (end) this.end = end;
			if (this.el.start) this.el.start.value = this.start || "";
			if (this.el.end) this.el.end.value = this.end || "";
			if (this.el.month && this.start) this.el.month.value = this.start.slice(0, 7);
			this.syncMonthLabel();
		}

		syncMonthLabel() {
			if (!this.el.month || !this.el.month.value) return;
			const [year, month] = this.el.month.value.split("-").map(Number);
			if (this.el.monthName) this.el.monthName.textContent = monthName(year, month - 1);
			// No tocar los inputs de rango: el modo "mes" calcula sus fechas
			// en getRange(). Si se escriben aquí, el modo rango pierde el día.
		}

		moveMonth(delta) {
			const ahora = this.el.month && this.el.month.value
				? new Date(Number(this.el.month.value.slice(0, 4)), Number(this.el.month.value.slice(5, 7)) - 1, 1)
				: new Date();
			ahora.setMonth(ahora.getMonth() + delta);
			this.el.month.value = `${ahora.getFullYear()}-${String(ahora.getMonth() + 1).padStart(2, "0")}`;
			this.syncMonthLabel();
			this.limpiarAviso();
		}

		applyPreset(tipo) {
			const hoyIso = hoyCostaRica();
			const [year, month] = hoyIso.split("-").map(Number);
			let inicio;
			let fin;
			if (tipo === "hoy") {
				inicio = hoyIso;
				fin = hoyIso;
			} else if (tipo === "mes-actual") {
				inicio = `${year}-${String(month).padStart(2, "0")}-01`;
				fin = hoyIso;
			} else {
				const mesAnterior = month === 1 ? 12 : month - 1;
				const anioAnterior = month === 1 ? year - 1 : year;
				inicio = `${anioAnterior}-${String(mesAnterior).padStart(2, "0")}-01`;
				fin = `${anioAnterior}-${String(mesAnterior).padStart(2, "0")}-${lastDay(anioAnterior, mesAnterior - 1)}`;
			}
			this.setMode("rango");
			this.setRange(inicio, fin);
			this.limpiarAviso();
		}

		getRange() {
			if (this.mode === "mes") {
				const [year, month] = (this.el.month.value || "").split("-").map(Number);
				if (!year || !month) return null;
				return {
					start: `${year}-${String(month).padStart(2, "0")}-01`,
					end: `${year}-${String(month).padStart(2, "0")}-${lastDay(year, month - 1)}`,
					mode: "mes"
				};
			}
			return { start: this.el.start.value, end: this.el.end.value, mode: "rango" };
		}

		mostrarAviso(texto) {
			if (!this.el.hint) return;
			this.el.hint.textContent = texto;
			this.el.hint.classList.add("ff-hint-error");
		}

		limpiarAviso() {
			if (!this.el.hint) return;
			this.el.hint.textContent = "Elegí un rango o un mes y luego aplicá el filtro.";
			this.el.hint.classList.remove("ff-hint-error");
		}

		apply() {
			const rango = this.getRange();
			if (!rango || !rango.start || !rango.end) {
				return this.mostrarAviso("Selecciona la fecha inicial y la final.");
			}
			if (rango.start > rango.end) {
				return this.mostrarAviso("La fecha inicial no puede ser mayor que la final.");
			}
			this.limpiarAviso();
			if (typeof this.options.onApply === "function") {
				this.options.onApply(rango);
			}
		}

		reset() {
			this.start = this.defaultStart;
			this.end = this.defaultEnd;
			this.setMode(this.defaultMode);
			this.setRange(this.start, this.end);
			this.limpiarAviso();
			const rango = this.getRange();
			if (typeof this.options.onReset === "function" && rango) {
				this.options.onReset(rango);
			}
		}

		setLoading(activo, texto) {
			if (!this.el.apply) return;
			if (activo) {
				this.el.apply.dataset.textoOriginal = this.el.apply.innerHTML;
				this.el.apply.disabled = true;
				this.el.apply.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ' + (texto || "Filtrando");
			} else {
				this.el.apply.disabled = false;
				this.el.apply.innerHTML = this.el.apply.dataset.textoOriginal || this.options.labels.aplicar;
			}
		}
	}

	window.FiltroFecha = FiltroFecha;
})();
