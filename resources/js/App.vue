<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';

const tokenKey = 'task_manager_token';
const userKey = 'task_manager_user';

const token = ref(localStorage.getItem(tokenKey) ?? '');
const user = ref(readStoredUser());
const isRegister = ref(false);
const loading = ref(false);
const message = ref('');
const error = ref('');
const tasks = ref([]);
const trashedTasks = ref([]);
const tags = ref([]);
const pagination = reactive({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 15,
});
const trashedPagination = reactive({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 15,
});
const fieldErrors = reactive({
    auth: {},
    task: {},
    edit: {},
    tag: {},
});

const authForm = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const taskForm = reactive({
    title: '',
    description: '',
    status: 'pending',
    due_date: '',
    tag_ids: [],
});

const editForm = reactive({
    id: null,
    title: '',
    description: '',
    status: 'pending',
    due_date: '',
    tag_ids: [],
});

const tagForm = reactive({
    name: '',
    color: '#ca5333',
});

const filters = reactive({
    status: '',
    search: '',
    tag_id: '',
    due_soon: false,
});

const isEditing = computed(() => editForm.id !== null);
const stats = computed(() => ({
    total: pagination.total,
    done: tasks.value.filter((task) => task.status === 'done').length,
    soon: tasks.value.filter((task) => task.due_soon).length,
}));

let authInterceptorId = null;

if (token.value) {
    window.axios.defaults.headers.common.Authorization = `Bearer ${token.value}`;
}

function readStoredUser() {
    const stored = localStorage.getItem(userKey);

    if (!stored) {
        return null;
    }

    try {
        return JSON.parse(stored);
    } catch {
        localStorage.removeItem(userKey);
        return null;
    }
}

function resetFeedback() {
    message.value = '';
    error.value = '';
}

function clearFieldErrors(group = null) {
    if (group) {
        fieldErrors[group] = {};
        return;
    }

    fieldErrors.auth = {};
    fieldErrors.task = {};
    fieldErrors.edit = {};
    fieldErrors.tag = {};
}

function assignFieldErrors(group, requestError) {
    fieldErrors[group] = requestError?.response?.data?.errors ?? {};
}

function fieldError(group, key) {
    return fieldErrors[group]?.[key]?.[0] ?? '';
}

function hasFieldError(group, key) {
    return Boolean(fieldError(group, key));
}

function persistSession(nextToken, nextUser) {
    token.value = nextToken;
    user.value = nextUser;
    localStorage.setItem(tokenKey, nextToken);
    localStorage.setItem(userKey, JSON.stringify(nextUser));
    window.axios.defaults.headers.common.Authorization = `Bearer ${nextToken}`;
}

function clearSession() {
    token.value = '';
    user.value = null;
    tasks.value = [];
    trashedTasks.value = [];
    resetTaskForm();
    resetEditForm();
    clearFieldErrors();
    localStorage.removeItem(tokenKey);
    localStorage.removeItem(userKey);
    delete window.axios.defaults.headers.common.Authorization;
}

function resetTaskForm() {
    taskForm.title = '';
    taskForm.description = '';
    taskForm.status = 'pending';
    taskForm.due_date = '';
    taskForm.tag_ids = [];
    clearFieldErrors('task');
}

function resetEditForm() {
    editForm.id = null;
    editForm.title = '';
    editForm.description = '';
    editForm.status = 'pending';
    editForm.due_date = '';
    editForm.tag_ids = [];
    clearFieldErrors('edit');
}

function startEditing(task) {
    editForm.id = task.id;
    editForm.title = task.title;
    editForm.description = task.description ?? '';
    editForm.status = task.status;
    editForm.due_date = toLocalDateTime(task.due_date);
    editForm.tag_ids = task.tags.map((tag) => tag.id);
    resetFeedback();
    clearFieldErrors('edit');
}

function toLocalDateTime(value) {
    if (!value) {
        return '';
    }

    const date = new Date(value);
    const timezoneOffset = date.getTimezoneOffset() * 60000;

    return new Date(date.getTime() - timezoneOffset).toISOString().slice(0, 16);
}

function toApiPayload(form) {
    return {
        title: form.title,
        description: form.description || null,
        status: form.status,
        due_date: form.due_date ? new Date(form.due_date).toISOString() : null,
        tag_ids: form.tag_ids,
    };
}

function syncPagination(target, meta) {
    target.currentPage = meta.current_page;
    target.lastPage = meta.last_page;
    target.total = meta.total;
    target.perPage = meta.per_page;
}

function formatDate(value) {
    if (!value) {
        return 'Sin fecha';
    }

    return new Intl.DateTimeFormat('es-ES', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

async function submitAuth() {
    resetFeedback();
    clearFieldErrors('auth');
    loading.value = true;

    try {
        const endpoint = isRegister.value ? '/api/register' : '/api/login';
        const payload = isRegister.value
            ? authForm
            : { email: authForm.email, password: authForm.password };

        const { data } = await window.axios.post(endpoint, payload);

        persistSession(data.token, data.user);
        message.value = isRegister.value ? 'Cuenta creada y sesión iniciada.' : 'Sesión iniciada.';
        authForm.name = '';
        authForm.email = '';
        authForm.password = '';
        authForm.password_confirmation = '';
        await loadDashboard();
    } catch (requestError) {
        assignFieldErrors('auth', requestError);
        error.value = extractError(requestError, 'No se ha podido autenticar.');
    } finally {
        loading.value = false;
    }
}

async function logout() {
    resetFeedback();

    try {
        await window.axios.post('/api/logout');
    } catch {
    } finally {
        clearSession();
        message.value = 'Sesión cerrada.';
    }
}

async function loadDashboard() {
    if (!token.value) {
        return;
    }

    loading.value = true;

    try {
        await Promise.all([loadTags(), loadTasks(1), loadTrashedTasks(1)]);
    } catch (requestError) {
        error.value = extractError(requestError, 'No se ha podido cargar el panel.');
    } finally {
        loading.value = false;
    }
}

async function loadTags() {
    const { data } = await window.axios.get('/api/tags');
    tags.value = data.data;
}

async function loadTasks(page = pagination.currentPage) {
    const { data } = await window.axios.get('/api/tasks', {
        params: {
            page,
            status: filters.status || undefined,
            search: filters.search || undefined,
            tag_id: filters.tag_id || undefined,
            due_soon: filters.due_soon ? 1 : undefined,
        },
    });

    tasks.value = data.data;
    syncPagination(pagination, data.meta);
}

async function loadTrashedTasks(page = trashedPagination.currentPage) {
    const { data } = await window.axios.get('/api/tasks/trashed', {
        params: { page },
    });

    trashedTasks.value = data.data;
    syncPagination(trashedPagination, data.meta);
}

async function submitTask() {
    resetFeedback();
    clearFieldErrors('task');

    try {
        await window.axios.post('/api/tasks', toApiPayload(taskForm));
        resetTaskForm();
        message.value = 'Tarea creada.';
        await Promise.all([loadTasks(1), loadTrashedTasks(1)]);
    } catch (requestError) {
        assignFieldErrors('task', requestError);
        error.value = extractError(requestError, 'No se ha podido crear la tarea.');
    }
}

async function updateTask() {
    if (!editForm.id) {
        return;
    }

    resetFeedback();
    clearFieldErrors('edit');

    try {
        await window.axios.put(`/api/tasks/${editForm.id}`, toApiPayload(editForm));
        message.value = 'Tarea actualizada.';
        resetEditForm();
        await loadTasks();
    } catch (requestError) {
        assignFieldErrors('edit', requestError);
        error.value = extractError(requestError, 'No se ha podido actualizar la tarea.');
    }
}

async function toggleTaskStatus(task) {
    resetFeedback();

    try {
        await window.axios.put(`/api/tasks/${task.id}`, {
            status: task.status === 'done' ? 'pending' : 'done',
        });

        await loadTasks();
    } catch (requestError) {
        error.value = extractError(requestError, 'No se ha podido actualizar la tarea.');
    }
}

async function deleteTask(taskId) {
    if (!window.confirm('Esta tarea se moverá a la papelera. ¿Continuar?')) {
        return;
    }

    resetFeedback();

    try {
        await window.axios.delete(`/api/tasks/${taskId}`);
        message.value = 'Tarea enviada a la papelera.';

        const nextPage = tasks.value.length === 1 && pagination.currentPage > 1
            ? pagination.currentPage - 1
            : pagination.currentPage;

        await Promise.all([loadTasks(nextPage), loadTrashedTasks(1)]);

        if (editForm.id === taskId) {
            resetEditForm();
        }
    } catch (requestError) {
        error.value = extractError(requestError, 'No se ha podido eliminar la tarea.');
    }
}

async function restoreTask(taskId) {
    resetFeedback();

    try {
        await window.axios.post(`/api/tasks/${taskId}/restore`);
        message.value = 'Tarea restaurada.';

        const nextPage = trashedTasks.value.length === 1 && trashedPagination.currentPage > 1
            ? trashedPagination.currentPage - 1
            : trashedPagination.currentPage;

        await Promise.all([loadTasks(1), loadTrashedTasks(nextPage)]);
    } catch (requestError) {
        error.value = extractError(requestError, 'No se ha podido restaurar la tarea.');
    }
}

async function submitTag() {
    resetFeedback();
    clearFieldErrors('tag');

    try {
        await window.axios.post('/api/tags', tagForm);
        tagForm.name = '';
        tagForm.color = '#ca5333';
        message.value = 'Etiqueta creada.';
        await loadTags();
    } catch (requestError) {
        assignFieldErrors('tag', requestError);
        error.value = extractError(requestError, 'No se ha podido crear la etiqueta.');
    }
}

async function applyFilters() {
    await loadTasks(1);
}

function clearFilters() {
    filters.status = '';
    filters.search = '';
    filters.tag_id = '';
    filters.due_soon = false;
    loadTasks(1);
}

function extractError(requestError, fallback) {
    return requestError?.response?.data?.message
        ?? Object.values(requestError?.response?.data?.errors ?? {})?.flat()?.[0]
        ?? fallback;
}

onMounted(() => {
    authInterceptorId = window.axios.interceptors.response.use(
        (response) => response,
        (requestError) => {
            if (requestError?.response?.status === 401 && token.value) {
                clearSession();
                error.value = 'La sesión ha caducado. Vuelve a iniciar sesión.';
            }

            return Promise.reject(requestError);
        },
    );

    if (token.value) {
        loadDashboard();
    }
});

onUnmounted(() => {
    if (authInterceptorId !== null) {
        window.axios.interceptors.response.eject(authInterceptorId);
    }
});
</script>

<template>
    <main class="shell">
        <section class="hero">
            <article class="hero-card hero-copy">
                <span class="kicker">Task Manager API + Vue</span>
                <h1>Un panel limpio para crear, filtrar y recuperar tareas.</h1>
                <p>
                    Interfaz sencilla sobre Laravel Sanctum. Puedes registrarte, crear tareas con etiquetas,
                    filtrar por estado, buscar texto, editar desde el panel y revisar la papelera sin salir de una sola pantalla.
                </p>

                <div class="hero-metrics">
                    <div class="metric">
                        <span class="muted">Activas</span>
                        <strong>{{ stats.total }}</strong>
                    </div>
                    <div class="metric">
                        <span class="muted">Completadas en página</span>
                        <strong>{{ stats.done }}</strong>
                    </div>
                    <div class="metric">
                        <span class="muted">Vencen pronto</span>
                        <strong>{{ stats.soon }}</strong>
                    </div>
                </div>
            </article>

            <section class="hero-card auth-card">
                <div class="auth-header">
                    <h2>{{ user ? `Hola, ${user.name}` : isRegister ? 'Crear cuenta' : 'Iniciar sesión' }}</h2>
                    <button
                        v-if="user"
                        class="button secondary"
                        type="button"
                        @click="logout"
                    >
                        Cerrar sesión
                    </button>
                    <button
                        v-else
                        class="button ghost"
                        type="button"
                        @click="isRegister = !isRegister"
                    >
                        {{ isRegister ? 'Tengo cuenta' : 'Quiero registrarme' }}
                    </button>
                </div>

                <div v-if="!user" class="grid">
                    <input
                        v-if="isRegister"
                        v-model="authForm.name"
                        class="input"
                        :class="{ invalid: hasFieldError('auth', 'name') }"
                        placeholder="Nombre"
                        type="text"
                    >
                    <p v-if="fieldError('auth', 'name')" class="field-error">{{ fieldError('auth', 'name') }}</p>

                    <input
                        v-model="authForm.email"
                        class="input"
                        :class="{ invalid: hasFieldError('auth', 'email') }"
                        placeholder="Email"
                        type="email"
                    >
                    <p v-if="fieldError('auth', 'email')" class="field-error">{{ fieldError('auth', 'email') }}</p>

                    <input
                        v-model="authForm.password"
                        class="input"
                        :class="{ invalid: hasFieldError('auth', 'password') }"
                        placeholder="Contraseña"
                        type="password"
                    >
                    <p v-if="fieldError('auth', 'password')" class="field-error">{{ fieldError('auth', 'password') }}</p>

                    <input
                        v-if="isRegister"
                        v-model="authForm.password_confirmation"
                        class="input"
                        placeholder="Confirmar contraseña"
                        type="password"
                    >

                    <button class="button primary" type="button" @click="submitAuth">
                        {{ loading ? 'Procesando...' : isRegister ? 'Crear cuenta' : 'Entrar' }}
                    </button>
                </div>
                <div v-else class="grid">
                    <div class="badge">
                        <span class="dot" style="color: var(--accent)"></span>
                        {{ user.email }}
                    </div>
                    <div class="demo-card">
                        <strong>Usuario demo</strong>
                        <span class="muted">demo@example.com / password123</span>
                    </div>
                </div>

                <p v-if="message" class="hint">{{ message }}</p>
                <p v-if="error" class="error">{{ error }}</p>
            </section>
        </section>

        <section v-if="user" class="dashboard">
            <aside class="stack">
                <section class="panel">
                    <div class="panel-header">
                        <h2>Nueva tarea</h2>
                        <span class="badge">POST /api/tasks</span>
                    </div>

                    <div class="grid">
                        <input
                            v-model="taskForm.title"
                            class="input"
                            :class="{ invalid: hasFieldError('task', 'title') }"
                            placeholder="Título"
                            type="text"
                        >
                        <p v-if="fieldError('task', 'title')" class="field-error">{{ fieldError('task', 'title') }}</p>

                        <textarea
                            v-model="taskForm.description"
                            class="textarea"
                            :class="{ invalid: hasFieldError('task', 'description') }"
                            placeholder="Descripción"
                        ></textarea>
                        <p v-if="fieldError('task', 'description')" class="field-error">{{ fieldError('task', 'description') }}</p>

                        <div class="grid two">
                            <select v-model="taskForm.status" class="select">
                                <option value="pending">Pendiente</option>
                                <option value="in_progress">En progreso</option>
                                <option value="done">Hecha</option>
                            </select>
                            <input
                                v-model="taskForm.due_date"
                                class="input"
                                :class="{ invalid: hasFieldError('task', 'due_date') }"
                                type="datetime-local"
                            >
                        </div>
                        <p v-if="fieldError('task', 'due_date')" class="field-error">{{ fieldError('task', 'due_date') }}</p>

                        <select
                            v-model="taskForm.tag_ids"
                            class="select"
                            :class="{ invalid: hasFieldError('task', 'tag_ids') || hasFieldError('task', 'tag_ids.0') }"
                            multiple
                        >
                            <option v-for="tag in tags" :key="tag.id" :value="tag.id">
                                {{ tag.name }}
                            </option>
                        </select>
                        <p v-if="fieldError('task', 'tag_ids')" class="field-error">{{ fieldError('task', 'tag_ids') }}</p>

                        <button class="button primary" type="button" @click="submitTask">Guardar tarea</button>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-header">
                        <h2>{{ isEditing ? 'Editar tarea' : 'Selecciona una tarea' }}</h2>
                        <button
                            v-if="isEditing"
                            class="button ghost"
                            type="button"
                            @click="resetEditForm"
                        >
                            Cerrar
                        </button>
                    </div>

                    <div v-if="isEditing" class="grid">
                        <input
                            v-model="editForm.title"
                            class="input"
                            :class="{ invalid: hasFieldError('edit', 'title') }"
                            placeholder="Título"
                            type="text"
                        >
                        <p v-if="fieldError('edit', 'title')" class="field-error">{{ fieldError('edit', 'title') }}</p>

                        <textarea
                            v-model="editForm.description"
                            class="textarea"
                            :class="{ invalid: hasFieldError('edit', 'description') }"
                            placeholder="Descripción"
                        ></textarea>
                        <p v-if="fieldError('edit', 'description')" class="field-error">{{ fieldError('edit', 'description') }}</p>

                        <div class="grid two">
                            <select v-model="editForm.status" class="select">
                                <option value="pending">Pendiente</option>
                                <option value="in_progress">En progreso</option>
                                <option value="done">Hecha</option>
                            </select>
                            <input
                                v-model="editForm.due_date"
                                class="input"
                                :class="{ invalid: hasFieldError('edit', 'due_date') }"
                                type="datetime-local"
                            >
                        </div>
                        <p v-if="fieldError('edit', 'due_date')" class="field-error">{{ fieldError('edit', 'due_date') }}</p>

                        <select
                            v-model="editForm.tag_ids"
                            class="select"
                            :class="{ invalid: hasFieldError('edit', 'tag_ids') || hasFieldError('edit', 'tag_ids.0') }"
                            multiple
                        >
                            <option v-for="tag in tags" :key="tag.id" :value="tag.id">
                                {{ tag.name }}
                            </option>
                        </select>
                        <p v-if="fieldError('edit', 'tag_ids')" class="field-error">{{ fieldError('edit', 'tag_ids') }}</p>

                        <div class="actions">
                            <button class="button primary" type="button" @click="updateTask">Guardar cambios</button>
                            <button class="button secondary" type="button" @click="resetEditForm">Cancelar</button>
                        </div>
                    </div>
                    <p v-else>
                        Pulsa “Editar” en cualquier tarjeta para modificar título, descripción, estado, fecha o etiquetas.
                    </p>
                </section>

                <section class="panel">
                    <div class="panel-header">
                        <h2>Nueva etiqueta</h2>
                        <span class="badge">POST /api/tags</span>
                    </div>

                    <div class="grid">
                        <input
                            v-model="tagForm.name"
                            class="input"
                            :class="{ invalid: hasFieldError('tag', 'name') }"
                            placeholder="Nombre"
                            type="text"
                        >
                        <p v-if="fieldError('tag', 'name')" class="field-error">{{ fieldError('tag', 'name') }}</p>

                        <input
                            v-model="tagForm.color"
                            class="input"
                            :class="{ invalid: hasFieldError('tag', 'color') }"
                            type="text"
                        >
                        <p v-if="fieldError('tag', 'color')" class="field-error">{{ fieldError('tag', 'color') }}</p>

                        <button class="button secondary" type="button" @click="submitTag">Crear etiqueta</button>
                    </div>
                </section>
            </aside>

            <section class="content">
                <section class="panel">
                    <div class="panel-header">
                        <h2>Filtros</h2>
                        <div class="actions">
                            <button class="button ghost" type="button" @click="applyFilters">Aplicar</button>
                            <button class="button ghost" type="button" @click="clearFilters">
                                Limpiar
                            </button>
                        </div>
                    </div>

                    <div class="grid two">
                        <select v-model="filters.status" class="select">
                            <option value="">Todos los estados</option>
                            <option value="pending">Pendiente</option>
                            <option value="in_progress">En progreso</option>
                            <option value="done">Hecha</option>
                        </select>
                        <select v-model="filters.tag_id" class="select">
                            <option value="">Todas las etiquetas</option>
                            <option v-for="tag in tags" :key="tag.id" :value="tag.id">
                                {{ tag.name }}
                            </option>
                        </select>
                    </div>

                    <div class="toolbar">
                        <input v-model="filters.search" class="input" placeholder="Buscar por título o descripción" type="text">
                        <label class="badge">
                            <input v-model="filters.due_soon" type="checkbox">
                            Solo vencen pronto
                        </label>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-header">
                        <h2>Tareas activas</h2>
                        <span class="badge">Página {{ pagination.currentPage }} de {{ pagination.lastPage }}</span>
                    </div>

                    <div v-if="tasks.length" class="tasks">
                        <article v-for="task in tasks" :key="task.id" class="task-card">
                            <div class="task-top">
                                <div>
                                    <h3>{{ task.title }}</h3>
                                    <p class="muted">{{ task.description || 'Sin descripción' }}</p>
                                </div>

                                <div class="task-actions">
                                    <button class="button ghost" type="button" @click="startEditing(task)">
                                        Editar
                                    </button>
                                    <button class="button secondary" type="button" @click="toggleTaskStatus(task)">
                                        {{ task.status === 'done' ? 'Reabrir' : 'Marcar hecha' }}
                                    </button>
                                    <button class="button danger" type="button" @click="deleteTask(task.id)">
                                        Eliminar
                                    </button>
                                </div>
                            </div>

                            <div class="pill-row">
                                <span class="pill">Estado: {{ task.status }}</span>
                                <span class="pill">Entrega: {{ formatDate(task.due_date) }}</span>
                                <span v-if="task.due_soon" class="pill">Vence pronto</span>
                            </div>

                            <div class="tag-row">
                                <span
                                    v-for="tag in task.tags"
                                    :key="tag.id"
                                    class="tag"
                                    :style="{ backgroundColor: tag.color }"
                                >
                                    {{ tag.name }}
                                </span>
                            </div>
                        </article>
                    </div>
                    <div v-else class="empty muted">No hay tareas para esos filtros.</div>

                    <div class="pagination">
                        <button
                            class="button ghost"
                            type="button"
                            :disabled="pagination.currentPage <= 1"
                            @click="loadTasks(pagination.currentPage - 1)"
                        >
                            Anterior
                        </button>
                        <span class="badge">{{ pagination.total }} tareas en total</span>
                        <button
                            class="button ghost"
                            type="button"
                            :disabled="pagination.currentPage >= pagination.lastPage"
                            @click="loadTasks(pagination.currentPage + 1)"
                        >
                            Siguiente
                        </button>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-header">
                        <h2>Papelera</h2>
                        <span class="badge">Página {{ trashedPagination.currentPage }} de {{ trashedPagination.lastPage }}</span>
                    </div>

                    <div v-if="trashedTasks.length" class="tasks">
                        <article v-for="task in trashedTasks" :key="task.id" class="task-card">
                            <div class="task-top">
                                <div>
                                    <h3>{{ task.title }}</h3>
                                    <p class="muted">Eliminada el {{ formatDate(task.deleted_at) }}</p>
                                </div>

                                <button class="button secondary" type="button" @click="restoreTask(task.id)">
                                    Restaurar
                                </button>
                            </div>
                        </article>
                    </div>
                    <div v-else class="empty muted">La papelera está vacía.</div>

                    <div class="pagination">
                        <button
                            class="button ghost"
                            type="button"
                            :disabled="trashedPagination.currentPage <= 1"
                            @click="loadTrashedTasks(trashedPagination.currentPage - 1)"
                        >
                            Anterior
                        </button>
                        <span class="badge">{{ trashedPagination.total }} tareas en papelera</span>
                        <button
                            class="button ghost"
                            type="button"
                            :disabled="trashedPagination.currentPage >= trashedPagination.lastPage"
                            @click="loadTrashedTasks(trashedPagination.currentPage + 1)"
                        >
                            Siguiente
                        </button>
                    </div>
                </section>
            </section>
        </section>
    </main>
</template>
