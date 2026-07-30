document.addEventListener('DOMContentLoaded', () => {
    // Utility to convert hex to rgba
    function hexToRgba(hex, alpha) {
        if (!hex || !hex.startsWith('#') || hex.length !== 7) return '';
        let r = parseInt(hex.slice(1, 3), 16),
            g = parseInt(hex.slice(3, 5), 16),
            b = parseInt(hex.slice(5, 7), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }

    const customSelects = document.querySelectorAll('select.custom-select');

    customSelects.forEach(selectElement => {
        // Build Custom Select Wrapper
        const container = document.createElement('div');
        container.className = 'custom-admin-select-container';
        container.style.width = selectElement.style.width;

        // Create Options Dropdown
        const optionsContainer = document.createElement('div');
        optionsContainer.className = 'custom-admin-select-options';

        // Function to close this specific select (Portal aware)
        function closeSelect() {
            container.classList.remove('open');
            const row = container.closest('tr');
            if (row) row.classList.remove('select-open');
            if (optionsContainer.parentNode === document.body) {
                optionsContainer.classList.remove('portal-open');
                document.body.removeChild(optionsContainer);
            }
        }
        container.closeSelect = closeSelect;

        // Hide native select
        selectElement.style.display = 'none';

        // Get initial selected option
        const selectedOption = selectElement.options[selectElement.selectedIndex] || selectElement.options[0];
        if (!selectedOption) {
            selectElement.style.display = 'block'; // Restore if empty
            return;
        }

        const selectedIcon = selectedOption.getAttribute('data-icon') || '';
        const selectedColor = selectedOption.getAttribute('data-color') || '';

        // Prioritize specific Option color, fallback to native inline border color
        const targetBorderColor = selectedColor || selectElement.style.borderColor || 'rgba(255, 255, 255, 0.1)';

        let dynamicBg = '';
        let dynamicShadow = '';
        if (targetBorderColor && targetBorderColor.startsWith('#')) {
            dynamicBg = hexToRgba(targetBorderColor, 0.05); // Minimalist BG
            dynamicShadow = 'none'; // No neon glow for simplicity
        }

        // Create Trigger
        const trigger = document.createElement('div');
        trigger.className = 'custom-admin-select-trigger';
        // Minimalist border opacity
        trigger.style.borderColor = (targetBorderColor && targetBorderColor.startsWith('#')) ? hexToRgba(targetBorderColor, 0.2) : targetBorderColor;
        trigger.style.backgroundColor = dynamicBg;
        if (dynamicShadow) trigger.style.boxShadow = dynamicShadow;
        trigger.innerHTML = `<span style="display:flex; align-items:center; gap:8px; ${selectedColor ? `color: ${selectedColor};` : ''} font-weight: 600;">${selectedIcon ? `<i class="${selectedIcon}"></i>` : ''} ${selectedOption.text}</span> <i class="fas fa-chevron-down arrow"></i>`;



        Array.from(selectElement.options).forEach(option => {
            const icon = option.getAttribute('data-icon') || '';
            const color = option.getAttribute('data-color') || '';
            const optionDiv = document.createElement('div');
            optionDiv.className = `custom-option ${option.selected ? 'selected' : ''}`;
            optionDiv.dataset.value = option.value;
            optionDiv.innerHTML = `<span style="display:flex; align-items:center; gap:8px; ${color ? `color: ${color};` : ''} font-weight: 500;">${icon ? `<i class="${icon}"></i>` : ''} ${option.text}</span>`;

            optionDiv.addEventListener('click', (e) => {
                e.stopPropagation();

                // Update native select
                selectElement.value = option.value;

                // Inherit or Update border colors
                const newTargetBorderColor = color || selectElement.style.borderColor || 'rgba(255, 255, 255, 0.1)';
                trigger.style.borderColor = (newTargetBorderColor && newTargetBorderColor.startsWith('#')) ? hexToRgba(newTargetBorderColor, 0.2) : newTargetBorderColor;
                if (newTargetBorderColor && newTargetBorderColor.startsWith('#')) {
                    trigger.style.backgroundColor = hexToRgba(newTargetBorderColor, 0.05);
                    trigger.style.boxShadow = 'none';
                } else {
                    trigger.style.backgroundColor = '';
                    trigger.style.boxShadow = '';
                }

                // (Removed manual dispatchEvent to prevent premature onchange attribute firing)


                // Handle inline onchange manually if it contains submit()
                const onchangeAttr = selectElement.getAttribute('onchange') || '';

                const proceedWithSubmit = () => {
                    const form = selectElement.closest('form');
                    if (form) {
                        trigger.style.opacity = '0.5';
                        trigger.style.pointerEvents = 'none';
                        form.submit();
                    }
                };

                const cancelSubmit = () => {
                    trigger.style.opacity = '1';
                    trigger.style.pointerEvents = 'auto';
                };

                if (onchangeAttr.includes('confirm(') || selectElement.dataset.confirm || selectElement.dataset.confirmUser) {
                    if (typeof window.showConfirmModal === 'function') {
                        let msg = '¿Confirmar cambios?';
                        if (selectElement.dataset.confirmUser) {
                            const user = selectElement.dataset.confirmUser;
                            const type = selectElement.dataset.confirmTypeLabel || 'ajuste';
                            const newVal = option.text;
                            msg = `¿Deseas cambiar el <span class="confirm-highlight">${type}</span> de <span class="confirm-highlight">${user}</span> a <span class="confirm-highlight">${newVal}</span>?`;
                        } else if (onchangeAttr.includes('confirm(')) {
                            const match = onchangeAttr.match(/confirm\(['"](.+?)['"]\)/);
                            msg = match ? match[1] : msg;
                        } else if (selectElement.dataset.confirm) {
                            msg = selectElement.dataset.confirm;
                        }

                        window.showConfirmModal({
                            title: selectElement.dataset.confirmTitle || '¿Estás seguro?',
                            text: msg,
                            icon: selectElement.dataset.confirmIcon || 'fa-question-circle',
                            typeClass: selectElement.dataset.confirmType || 'confirm-icon-info',
                            confirmText: selectElement.dataset.confirmBtn || 'Confirmar',
                            onConfirm: proceedWithSubmit
                        });
                        window.addEventListener('confirmModalClosed', cancelSubmit, { once: true });
                    } else {
                        const match = onchangeAttr.match(/confirm\(['"](.+?)['"]\)/);
                        const msg = match ? match[1] : (selectElement.dataset.confirm || '¿Confirmar cambios?');
                        if (confirm(msg)) proceedWithSubmit();
                        else cancelSubmit();
                    }
                } else {
                    // Standard change event dispatch for custom listeners (like updateFilters())
                    selectElement.dispatchEvent(new Event('change', { bubbles: true }));

                    // Specific check for inline onchange attribute if dispatchEvent is not enough
                    if (onchangeAttr && !onchangeAttr.includes('this.form.submit()') && !onchangeAttr.includes('confirm(')) {
                        try {
                            // If it's a simple function call like updateFilters(), this helps
                            const funcName = onchangeAttr.split('(')[0].trim();
                            if (typeof window[funcName] === 'function') {
                                window[funcName].call(selectElement);
                            }
                        } catch (e) {
                            console.error("Custom onchange execution failed:", e);
                        }
                    }

                    if (selectElement.dataset.autoSubmit === 'true') {
                        proceedWithSubmit();
                    }
                }

                // Update UI state
                trigger.innerHTML = `<span style="display:flex; align-items:center; gap:8px; ${color ? `color: ${color};` : ''} font-weight: 600;">${icon ? `<i class="${icon}"></i>` : ''} ${option.text}</span> <i class="fas fa-chevron-down arrow"></i>`;
                Array.from(optionsContainer.children).forEach(child => child.classList.remove('selected'));
                optionDiv.classList.add('selected');

                // Close dropdown
                closeSelect();
            });

            optionsContainer.appendChild(optionDiv);
        });


        // Toggle Open/Close
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = container.classList.contains('open');

            // Close all other selects first
            document.querySelectorAll('.custom-admin-select-container').forEach(c => {
                if (c !== container && c.closeSelect) c.closeSelect();
            });

            if (!isOpen) {
                container.classList.add('open');
                const row = container.closest('tr');
                if (row) row.classList.add('select-open');

                // Portal positioning
                const rect = trigger.getBoundingClientRect();
                optionsContainer.style.position = 'fixed';
                optionsContainer.style.top = (rect.bottom + 5) + 'px';
                optionsContainer.style.left = rect.left + 'px';
                optionsContainer.style.width = rect.width + 'px';
                optionsContainer.style.margin = '0';
                optionsContainer.style.zIndex = '99999';
                optionsContainer.classList.add('portal-open');
                document.body.appendChild(optionsContainer);
            } else {
                closeSelect();
            }
        });

        // Assemble
        container.appendChild(trigger);
        // optionsContainer is NOT appended here, only to body on click
        selectElement.parentNode.insertBefore(container, selectElement);
        container.appendChild(selectElement);
    });

    // Global click listener to close all dropdowns
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.custom-admin-select-container') && !e.target.closest('.custom-admin-select-options')) {
            document.querySelectorAll('.custom-admin-select-container').forEach(container => {
                if (container.closeSelect) container.closeSelect();
            });
        }
    });

    // Close on scroll for safety
    window.addEventListener('scroll', () => {
        document.querySelectorAll('.custom-admin-select-container').forEach(container => {
            if (container.closeSelect) container.closeSelect();
        });
    }, { passive: true });
});
