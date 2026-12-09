
@props([
    'id',
    'title' => 'Are you sure?',
    'message' => 'Please confirm that you want to continue.',
    'action',
    'confirmText' => 'Confirm',
    'triggerText' => 'Open',
    'variant' => 'primary',
    'method' => 'POST',
])

@php
    $variants = [
        'success' => [
            'color' => '#16a34a',
            'soft' => '#dcfce7',
            'icon' => '✓',
        ],
        'danger' => [
            'color' => '#dc2626',
            'soft' => '#fee2e2',
            'icon' => '!',
        ],
        'warning' => [
            'color' => '#d97706',
            'soft' => '#fef3c7',
            'icon' => '!',
        ],
        'primary' => [
            'color' => '#2563eb',
            'soft' => '#dbeafe',
            'icon' => '?',
        ],
    ];

    $style = $variants[$variant] ?? $variants['primary'];
    $httpMethod = strtoupper($method);
@endphp

{{-- TRIGGER BUTTON --}}
<button
    type="button"
    data-admin-modal-open="{{ $id }}"
    {{ $attributes->except(['class']) }}
    class="{{ $attributes->get('class', '') }}"
>
    {{ $triggerText }}
</button>

{{-- MODAL --}}
<div
    id="{{ $id }}"
    data-admin-confirm-modal
    style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,.60);align-items:center;justify-content:center;padding:20px;"
>
    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $id }}Title"
        style="width:100%;max-width:440px;max-height:90vh;overflow-y:auto;background:#ffffff;border-radius:18px;padding:28px;box-shadow:0 25px 70px rgba(0,0,0,.25);"
    >
        <div style="text-align:center;">

            {{-- ICON --}}
            <div style="width:65px;height:65px;border-radius:50%;background:{{ $style['soft'] }};color:{{ $style['color'] }};display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700;margin:0 auto 18px;">
                {{ $style['icon'] }}
            </div>

            {{-- TITLE --}}
            <h2
                id="{{ $id }}Title"
                style="font-size:21px;font-weight:700;color:#111827;margin-bottom:9px;"
            >
                {{ $title }}
            </h2>

            {{-- MESSAGE --}}
            <p style="font-size:14px;color:#6b7280;line-height:1.7;margin-bottom:20px;">
                {{ $message }}
            </p>

            {{-- OPTIONAL DETAILS --}}
            @if (isset($details))
                <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:13px;margin-bottom:20px;text-align:left;">
                    {{ $details }}
                </div>
            @endif

            {{-- FORM --}}
            <form
                method="POST"
                action="{{ $action }}"
                style="text-align:left;"
            >
                @csrf

                @if ($httpMethod !== 'POST')
                    @method($httpMethod)
                @endif

                {{-- OPTIONAL FORM FIELDS --}}
                @if (isset($fields))
                    <div style="margin-bottom:20px;">
                        {{ $fields }}
                    </div>
                @endif

                {{-- ACTION BUTTONS --}}
                <div style="display:flex;gap:10px;">

                    <button
                        type="button"
                        data-admin-modal-close="{{ $id }}"
                        style="flex:1;padding:12px;border:1px solid #d1d5db;border-radius:9px;background:#ffffff;color:#374151;font-size:14px;font-weight:600;cursor:pointer;"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        style="flex:1;padding:12px;border:0;border-radius:9px;background:{{ $style['color'] }};color:#ffffff;font-size:14px;font-weight:700;cursor:pointer;"
                    >
                        {{ $confirmText }}
                    </button>

                </div>
            </form>
        </div>
    </div>
</div>

@once
    <script>
        (function () {
            if (window.adminConfirmModalInitialized) return;

            window.adminConfirmModalInitialized = true;

            function openModal(id) {
                const modal = document.getElementById(id);

                if (!modal) return;

                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';

                const firstButton = modal.querySelector('[data-admin-modal-close]');
                if (firstButton) firstButton.focus();
            }

            function closeModal(modal) {
                if (!modal) return;

                modal.style.display = 'none';

                const anotherOpenModal = document.querySelector(
                    '[data-admin-confirm-modal][style*="display: flex"]'
                );

                if (!anotherOpenModal) {
                    document.body.style.overflow = '';
                }
            }

            document.addEventListener('click', function (event) {
                const openButton = event.target.closest('[data-admin-modal-open]');

                if (openButton) {
                    event.preventDefault();
                    openModal(openButton.dataset.adminModalOpen);
                    return;
                }

                const closeButton = event.target.closest('[data-admin-modal-close]');

                if (closeButton) {
                    event.preventDefault();
                    closeModal(closeButton.closest('[data-admin-confirm-modal]'));
                    return;
                }

                if (event.target.matches('[data-admin-confirm-modal]')) {
                    closeModal(event.target);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    document.querySelectorAll('[data-admin-confirm-modal]').forEach(function (modal) {
                        closeModal(modal);
                    });
                }
            });
        })();
    </script>
@endonce
