<div
    x-data="{
        id: 'confirm-modal',
        open: false,
        title: '',
        message: '',
        onConfirm: null,
        show(options) {
            this.title = options.title;
            this.message = options.message;
            this.onConfirm = options.onConfirm;
            this.open = true;
        },
        close() {
            this.open = false;
            this.onConfirm = null;
        },
        confirm() {
            const callback = this.onConfirm;
            this.close();
            if (typeof callback === 'function') {
                callback();
            }
        }
    }"
    x-on:open-confirm.window="show($event.detail)"
    x-on:keydown.escape.window="close()"
    x-show="open"
    x-cloak
    style="display: none;"
    :id="id"
    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
    role="presentation"
>
    <div class="absolute inset-0 bg-neutral-950/60" x-on:click="close()"></div>
    <section
        class="relative w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 text-neutral-800 shadow-xl dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-modal-title"
        aria-describedby="confirm-modal-message"
        x-on:click.stop
    >
        <h2 id="confirm-modal-title" class="text-lg font-semibold text-neutral-800 dark:text-neutral-100" x-text="title"></h2>
        <p id="confirm-modal-message" class="mt-3 text-sm text-neutral-600 dark:text-neutral-300" x-text="message"></p>
        <div class="mt-6 flex justify-end gap-3">
            <button
                type="button"
                x-on:click="close()"
                class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-4 py-2 font-semibold text-neutral-700 hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700 dark:focus-visible:ring-offset-neutral-900"
            >
                {{ __('Cancel') }}
            </button>
            <button
                type="button"
                x-on:click="confirm()"
                class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900"
            >
                {{ __('Confirm') }}
            </button>
        </div>
    </section>
</div>
