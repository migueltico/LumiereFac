/**
 * Lumi · Tipos para editores (VS Code, WebStorm).
 * No se ejecuta; solo da autocompletado incluso en proyectos JavaScript.
 */

export type Getter<T> = () => T;

export interface Setter<T> {
  (value: T | ((previous: T) => T)): T;
  /** Guarda una función como valor (el setter normal la trata como updater). */
  asValue(value: T): void;
}

export type Signal<T> = [Getter<T>, Setter<T>];

/* ------------------------------------------------------------------ */
/* Reactividad                                                         */
/* ------------------------------------------------------------------ */

export function signal<T>(initial: T): Signal<T>;
export function computed<T>(fn: () => T): Getter<T>;
export function effect(fn: () => void | (() => void)): () => void;
export function batch<T>(fn: () => T): T;
export function untracked<T>(fn: () => T): T;
export function reactive<T extends object>(target: T): T;
export function toRaw<T>(value: T): T;
export function setErrorHandler(handler: ((error: unknown) => void) | null): void;
export function watch<T>(
  source: Getter<T> | T,
  callback: (value: T, previous: T | undefined) => void,
  options?: { immediate?: boolean; equals?: (a: T, b: T) => boolean }
): () => void;
export function configure(options: { warnings?: boolean; autoBatch?: boolean }): {
  warnings: boolean;
  autoBatch: boolean;
};

/* ------------------------------------------------------------------ */
/* Plantillas                                                          */
/* ------------------------------------------------------------------ */

export class TemplateResult {
  constructor(strings: TemplateStringsArray, values: unknown[], svg?: boolean);
  strings: TemplateStringsArray;
  values: unknown[];
  svg: boolean;
}

export interface RenderInstance {
  strings: TemplateStringsArray;
  parts: unknown[];
  container: Element | DocumentFragment;
}

export function html(strings: TemplateStringsArray, ...values: unknown[]): TemplateResult;
export function svg(strings: TemplateStringsArray, ...values: unknown[]): TemplateResult;
export function render(container: Element | DocumentFragment, result: TemplateResult): RenderInstance;
export function renderEffect(
  container: Element | DocumentFragment,
  templateFn: () => TemplateResult
): () => void;
export function update(instance: RenderInstance, result: TemplateResult): boolean;
export function unmount(instance: RenderInstance | null): void;

/* ------------------------------------------------------------------ */
/* Componentes                                                         */
/* ------------------------------------------------------------------ */

export interface ComponentContext {
  /** Registra una limpieza para cuando el componente se desmonte. */
  onCleanup(fn: () => void): void;
}

export interface PropDefinition<T = unknown> {
  type?: NumberConstructor | StringConstructor | BooleanConstructor | ArrayConstructor | ObjectConstructor;
  default?: T;
}

export type PropsDecl = Record<string, PropDefinition | string | number | boolean | null>;

export interface ComponentOptions {
  props?: PropsDecl;
  state?: () => Record<string, unknown>;
  /** Sección de lógica: devuelve los bindings que recibe html(). */
  script?: (this: any, context: ComponentContext) => any;
  /** Sección de plantilla: recibe los bindings de script(). */
  html?: (this: any, bindings: any) => unknown;
  /** Sección de estilos (con `&` para acotar al componente). */
  css?: string;
  /** Nombres anteriores (siguen funcionando). */
  template?: (this: any, bindings: any) => unknown;
  styles?: string;
  shadow?: boolean;
  methods?: Record<string, (...args: any[]) => any>;
  setup?: (this: any, context: ComponentContext) => any;
  onConnected?: (this: any) => void;
  onDisconnected?: (this: any) => void;
  onUpdated?: (this: any) => void;
  errorTemplate?: (this: any, error: unknown) => unknown;
}

export function defineComponent(tag: string, options?: ComponentOptions): CustomElementConstructor;

export function provideOn(element: Element, key: string, value: unknown): () => void;
export function injectFrom(element: Element, key: string, fallback?: unknown): unknown;

/* ------------------------------------------------------------------ */
/* Directivas                                                          */
/* ------------------------------------------------------------------ */

export function when(condition: unknown, render: () => unknown, otherwise?: () => unknown): unknown;
export function repeat<T>(
  items: T[],
  keyFn: ((item: T, index: number) => unknown) | null,
  render: (item: T, index: number) => unknown
): unknown;
export function pageWindow(
  current: number,
  total: number,
  options?: { windowSize?: number; edgeCount?: number }
): Array<number | '…'>;
export function classMap(values: Record<string, unknown>): string;
export function styleMap(values: Record<string, string | number | null | undefined>): string;
export function onInput(handler: (value: string, event: Event) => void): (event: Event) => void;
export function onChange(handler: (value: string, event: Event) => void): (event: Event) => void;
export function model(target: any, key: string): unknown;
export function unsafeHTML(markup: string): Node;

/* ------------------------------------------------------------------ */
/* Router                                                              */
/* ------------------------------------------------------------------ */

export interface RouteMatch {
  route: RouteConfig;
  params: Record<string, string>;
  query: Record<string, string>;
  path: string;
  href: string;
  notFound?: boolean;
}

export interface RouteConfig {
  path: string;
  component?: string;
  redirect?: string;
  guard?: (to: RouteMatch, from: RouteMatch | null) => boolean | string | void;
  props?: Record<string, unknown> | ((match: RouteMatch) => Record<string, unknown>);
}

export interface RouterOptions {
  routes: RouteConfig[];
  mode?: 'hash' | 'history';
  base?: string;
  scrollToTop?: boolean;
  restoreScroll?: boolean;
}

export type NavigationGuard = (to: RouteMatch | null, from: RouteMatch | null) => boolean | string | void;

export interface Router {
  mode: 'hash' | 'history';
  base: string;
  current: Getter<RouteMatch | null>;
  path: string;
  route: RouteConfig | null;
  params: Record<string, string>;
  query: Record<string, string>;
  navigate(path: string, options?: { replace?: boolean }): void;
  href(path: string): string;
  resolve(path: string): RouteMatch | null;
  back(): void;
  isActive(path: string, options?: { exact?: boolean }): boolean;
  setQuery(patch: Record<string, string | undefined>, options?: { replace?: boolean }): void;
  beforeEach(guard: NavigationGuard): () => void;
  afterEach(hook: (to: RouteMatch | null, from: RouteMatch | null) => void): () => void;
  refresh(): void;
  destroy(): void;
}

export function createRouter(options: RouterOptions): Router;
export function createRouterView(router: Router): () => Node | null;
export function routerLink(
  router: Router,
  path: string,
  label: string,
  options?: { exact?: boolean; activeClass?: string }
): { href: string; label: string; active: boolean; className: string };
export function linkTo(
  router: Router,
  path: string,
  content: unknown,
  options?: { className?: string; activeClass?: string; exact?: boolean; onClick?: (event: Event) => void }
): TemplateResult;

/* ------------------------------------------------------------------ */
/* Store y persistencia                                                */
/* ------------------------------------------------------------------ */

export type StorageKind = 'local' | 'session' | 'memory';

export interface PersistOptions {
  storage?: StorageKind;
  ttl?: number;
  version?: number;
  migrate?: (data: unknown, version: number) => unknown;
  debounce?: number;
  sync?: boolean;
}

export interface StoreOptions extends PersistOptions {
  persist?: string;
}

export interface Store<T extends Record<string, any>> {
  state: T;
  subscribe(listener: (state: T) => void): () => void;
  reset(): T;
  destroy(): void;
  initial: T;
}

export function createStore<T extends Record<string, any>>(initial?: T, options?: StoreOptions): Store<T>;
export function persistedSignal<T>(
  key: string,
  initial: T,
  options?: PersistOptions
): [Getter<T>, Setter<T> & { reset(): void }];
export function readPersisted<T>(key: string, options?: PersistOptions): T | undefined;
export function writePersisted(key: string, value: unknown, options?: PersistOptions): boolean;
export function clearPersisted(key: string, options?: PersistOptions): boolean;
export function onStorage(key: string, handler: (value: unknown) => void): () => void;

/* ------------------------------------------------------------------ */
/* Datos asíncronos                                                    */
/* ------------------------------------------------------------------ */

export interface ResourceContext {
  signal?: AbortSignal;
  attempt: number;
}

export interface ResourceOptions<T> {
  immediate?: boolean;
  initial?: T;
  args?: unknown[];
  retry?: { attempts?: number; delay?: number };
  poll?: number;
  dedupe?: boolean;
  key?: (...args: unknown[]) => string;
}

export interface Resource<T> {
  data: Getter<T>;
  error: Getter<Error | null>;
  loading: Getter<boolean>;
  started: Getter<boolean>;
  load(...args: unknown[]): Promise<T | null>;
  reload(): Promise<T | null>;
  cancel(): void;
  mutate(value: T): T;
  args(): unknown[];
  reset(): void;
}

export function resource<T>(
  fetcher: (...args: any[]) => Promise<T>,
  options?: ResourceOptions<T>
): Resource<T>;

export interface QueryOptions<T> extends ResourceOptions<T> {
  params?: () => Record<string, unknown>;
  equals?: (args: Record<string, unknown>) => string;
  onCleanup?: (fn: () => void) => void;
}

export interface Query<T> extends Resource<T> {
  refresh(): void;
  stop(): void;
}

export function createQuery<T>(fetcher: (args: any, context: ResourceContext) => Promise<T>, options?: QueryOptions<T>): Query<T>;

export function jsonFetch<T = unknown>(url: string, options?: RequestInit): Promise<T>;
export function postForm<T = unknown>(url: string, data: Record<string, unknown>, options?: RequestInit): Promise<T>;
export function toFormData(data: Record<string, unknown>): FormData;
export function nextTick(ms?: number): Promise<void>;

/* ------------------------------------------------------------------ */
/* Formularios                                                         */
/* ------------------------------------------------------------------ */

export type RuleValue =
  | false
  | ((value: unknown, values: Record<string, unknown>) => string | void)
  | {
      required?: boolean | string;
      min?: number;
      max?: number;
      email?: boolean | string;
      pattern?: RegExp;
      match?: string;
      validateAsync?: (value: unknown, values: Record<string, unknown>) => Promise<string | void>;
      requiredMessage?: string;
      minMessage?: string;
      maxMessage?: string;
      emailMessage?: string;
      patternMessage?: string;
      matchMessage?: string;
    };

export type FormRules = Record<string, RuleValue>;

export interface Form<T extends Record<string, any>> {
  values: T;
  errors: Record<string, string>;
  touched: Record<string, boolean>;
  submitting: Getter<boolean>;
  submitted: Getter<boolean>;
  validating: Getter<boolean>;
  valid: Getter<boolean>;
  isDirty: Getter<boolean>;
  set(name: string, value: unknown): unknown;
  input(name: string): (event: Event) => void;
  blur(name: string): () => void;
  validate(): boolean;
  validateField(name: string): boolean;
  validateAsync(): Promise<boolean>;
  validateFieldAsync(name: string): Promise<boolean>;
  setErrors(mapping: Record<string, string>): void;
  clearErrors(): void;
  reset(next?: Partial<T>): void;
  handleSubmit(onValid: (values: T) => unknown): (event?: Event) => Promise<unknown>;
  errorOf(name: string): string;
}

export function createForm<T extends Record<string, any>>(initial: T, rules?: FormRules): Form<T>;

/* ------------------------------------------------------------------ */
/* Montaje y utilidades                                                */
/* ------------------------------------------------------------------ */

export function mount(tag: string, target: string | Element | null, props?: Record<string, unknown>): HTMLElement;
export function mountApp(
  tag: string,
  target: string | Element | null,
  props?: Record<string, unknown>
): { element: HTMLElement; dispose(): void };
export function autoMount(root?: ParentNode): Promise<HTMLElement[]>;
export function propsFromElement(node: Element): Record<string, unknown>;

export function portal(content: unknown, target?: string | Element): TemplateResult;
export function defineAsyncComponent(
  tag: string,
  loader: () => Promise<{ tag?: string; default?: string; component?: string } | void>,
  options?: {
    component?: string;
    loading?: () => unknown;
    error?: (error: unknown) => unknown;
  }
): void;

export interface InspectResult {
  components: Array<{ componente: string; montados: number; renders: number; ultimoMs: number }>;
  instances: number;
  totalRenders: number;
}

export function inspect(): InspectResult;
export function listComponents(): string[];

export function renderTest(
  tag: string,
  props?: Record<string, unknown>,
  options?: { container?: Element }
): Promise<{ element: HTMLElement; container: Element; cleanup(): void }>;
export const fireEvent: {
  click(element: Element): void;
  input(element: HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement, value: string): void;
  change(element: HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement, value: string): void;
  submit(element: Element): void;
  key(element: Element, key: string): void;
};
export function waitFor(condition: () => unknown, options?: { timeout?: number; interval?: number }): Promise<unknown>;

export function notify(message: string, options?: { tipo?: 'info' | 'exito' | 'error' | 'aviso'; duracion?: number }): number;
export function dismiss(id: number): void;
export function clearToasts(): void;
