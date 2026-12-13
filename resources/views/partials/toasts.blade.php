{{-- Toasts: fired by `$this->dispatch('toast', ...)` or flashed into the session before a redirect. --}}
<div class="toast-stack" x-data="toaster(@js(session('toast')))" @toast.window="add($event.detail)">
    <template x-for="item in items" :key="item.id">
        <div class="alert shadow d-flex align-items-start gap-2 mb-2 py-2" role="status"
             :class="'alert-' + (item.type || 'success')" x-transition.opacity>
            <i class="bi mt-1" :class="{
                'bi-check-circle-fill': !item.type || item.type === 'success',
                'bi-exclamation-triangle-fill': item.type === 'danger',
                'bi-info-circle-fill': item.type === 'info' || item.type === 'warning',
            }"></i>
            <span class="flex-grow-1" x-text="item.message"></span>
            <button type="button" class="btn-close btn-sm" @click="remove(item.id)" aria-label="إغلاق"></button>
        </div>
    </template>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('toaster', (initial) => ({
            items: [],
            init() {
                if (initial) this.add(initial);
            },
            add(toast) {
                const id = Date.now() + Math.random();
                this.items.push({ id, ...toast });
                setTimeout(() => this.remove(id), toast.type === 'danger' ? 8000 : 4000);
            },
            remove(id) {
                this.items = this.items.filter((item) => item.id !== id);
            },
        }));
    });
</script>
