document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-loading-form]');

    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) {
                return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton) {
                return;
            }

            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');

            const defaultLabel = submitButton.querySelector('[data-label-default]');
            const loadingLabel = submitButton.querySelector('[data-label-loading]');

            if (defaultLabel && loadingLabel) {
                defaultLabel.classList.add('hidden');
                loadingLabel.classList.remove('hidden');
                loadingLabel.classList.add('inline-flex');
            }
        });
    });

    const viewportFrame = document.querySelector('[data-preview-viewport]');
    const viewportButtons = document.querySelectorAll('[data-viewport-mode]');

    if (viewportFrame && viewportButtons.length > 0) {
        const modeWidths = {
            desktop: 'max-w-full',
            tablet: 'max-w-[768px]',
            mobile: 'max-w-[390px]',
        };

        viewportButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const mode = button.getAttribute('data-viewport-mode') || 'desktop';

                Object.values(modeWidths).forEach((cls) => viewportFrame.classList.remove(cls));
                viewportFrame.classList.add(modeWidths[mode] || modeWidths.desktop);

                viewportButtons.forEach((btn) => {
                    const isActive = btn === button;
                    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    btn.classList.toggle('bg-indigo-500', isActive);
                    btn.classList.toggle('text-white', isActive);
                    btn.classList.toggle('bg-slate-900', !isActive);
                    btn.classList.toggle('text-slate-300', !isActive);
                });
            });
        });
    }

    const copyButtons = document.querySelectorAll('[data-copy-url]');
    copyButtons.forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.getAttribute('data-copy-url');
            if (!url || !navigator.clipboard) {
                return;
            }

            try {
                await navigator.clipboard.writeText(url);
                const original = button.textContent;
                button.textContent = 'Copied!';
                setTimeout(() => {
                    button.textContent = original;
                }, 1800);
            } catch {
                // Clipboard permission denied; URL remains selectable
            }
        });
    });

    const navToggles = document.querySelectorAll('[data-nav-toggle]');
    navToggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const targetId = toggle.getAttribute('data-nav-toggle');
            const menu = targetId ? document.getElementById(targetId) : null;
            if (!menu) {
                return;
            }

            const isHidden = menu.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        });
    });

    // Visual Identity Customization Studio (immediate zero-reload preview + contrast guard)
    const studioRoot = document.querySelector('[data-visual-studio]');
    const studioDataEl = document.getElementById('visual-identity-studio-data');
    const siteRoot = document.querySelector('[data-site-root]');

    if (studioRoot && studioDataEl && siteRoot) {
        let catalog = {};
        try {
            catalog = JSON.parse(studioDataEl.textContent || '{}');
        } catch {
            catalog = {};
        }

        const palettes = catalog.palettes || {};
        const fonts = catalog.fonts || {};
        const presets = catalog.presets || {};
        const scales = catalog.scales || {};
        const bodySizes = catalog.bodySizes || {};
        const letterSpacings = catalog.letterSpacings || {};
        const lineHeights = catalog.lineHeights || {};
        const savedVars = catalog.savedVars || {};
        const savedLabel = catalog.savedLabel || '';

        const paletteInput = studioRoot.querySelector('input[name="palette_key"]');
        const appearanceInput = studioRoot.querySelector('input[name="appearance_mode"]');
        const presetInput = studioRoot.querySelector('input[name="typography[preset_key]"]');
        const clearColorsInput = studioRoot.querySelector('input[name="clear_custom_colors"]');
        const sampleCard = studioRoot.querySelector('[data-studio-typo-sample]');
        const activeLabelEl = siteRoot.querySelector('[data-vi-active-label]');
        const contrastBanner = studioRoot.querySelector('[data-live-contrast-banner]');
        const contrastList = studioRoot.querySelector('[data-live-contrast-list]');
        const compareBtn = studioRoot.querySelector('[data-compare-saved]');

        let compareMode = false;

        const isHex = (v) => typeof v === 'string' && /^#[0-9A-Fa-f]{6}$/.test(v.trim());

        const hexLuminance = (hex) => {
            const clean = hex.replace('#', '');
            const toLin = (c) => {
                const s = parseInt(c, 16) / 255;
                return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
            };
            const r = toLin(clean.slice(0, 2));
            const g = toLin(clean.slice(2, 4));
            const b = toLin(clean.slice(4, 6));
            return 0.2126 * r + 0.7152 * g + 0.0722 * b;
        };

        const contrastRatio = (hex1, hex2) => {
            if (!isHex(hex1) || !isHex(hex2)) return 21;
            const l1 = hexLuminance(hex1);
            const l2 = hexLuminance(hex2);
            const lighter = Math.max(l1, l2);
            const darker = Math.min(l1, l2);
            return (lighter + 0.05) / (darker + 0.05);
        };

        const accessibleFg = (bgHex) => {
            return contrastRatio('#FFFFFF', bgHex) >= contrastRatio('#111827', bgHex) ? '#FFFFFF' : '#111827';
        };

        const getFieldVal = (name) => {
            const el = studioRoot.querySelector(`[name="${name}"]`);
            return el ? el.value : '';
        };

        const setFieldVal = (name, val) => {
            const el = studioRoot.querySelector(`[name="${name}"]`);
            if (el) el.value = val;
        };

        const computeVarsFromForm = () => {
            const paletteKey = paletteInput?.value || 'cool_winter';
            const appearanceMode = appearanceInput?.value || 'light';
            const palette = palettes[paletteKey] || Object.values(palettes)[0];
            if (!palette) return null;

            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const effectiveMode = appearanceMode === 'system' ? (prefersDark ? 'dark' : 'light') : appearanceMode;
            const base = { ...(effectiveMode === 'dark' ? palette.dark : palette.light) };

            const customPrimary = getFieldVal('custom_colors[primary]').trim();
            const customAccent = getFieldVal('custom_colors[accent]').trim();
            const customBg = getFieldVal('custom_colors[background]').trim();
            const customTextPrimary = getFieldVal('custom_colors[text_primary]').trim();
            const customTextSecondary = getFieldVal('custom_colors[text_secondary]').trim();

            if (isHex(customPrimary)) {
                base.primary = customPrimary;
                base.button_background = customPrimary;
                base.link = customPrimary;
                base.focus_ring = customPrimary;
                base.primary_text = accessibleFg(customPrimary);
                base.button_text = base.primary_text;
            }
            if (isHex(customAccent)) {
                base.accent = customAccent;
                base.accent_text = accessibleFg(customAccent);
            }
            if (effectiveMode === 'light' || appearanceMode === 'dark') {
                if (isHex(customBg)) {
                    base.background = customBg;
                    base.surface = customBg;
                    base.surface_muted = customBg;
                }
                if (isHex(customTextPrimary)) base.text_primary = customTextPrimary;
                if (isHex(customTextSecondary)) base.text_secondary = customTextSecondary;
            }

            const hFont = fonts[getFieldVal('typography[heading_font]')]?.css || fonts.instrument_sans?.css || 'sans-serif';
            const bFont = fonts[getFieldVal('typography[body_font]')]?.css || fonts.instrument_sans?.css || 'sans-serif';
            const aFont = fonts[getFieldVal('typography[accent_font]')]?.css || hFont;
            const hScale = scales[getFieldVal('typography[heading_scale]')] || scales.balanced || { h1: '2.5rem', h2: '1.75rem' };
            const bSize = bodySizes[getFieldVal('typography[body_size]')]?.css || '1rem';
            const lSpace = letterSpacings[getFieldVal('typography[letter_spacing]')]?.css || '0em';
            const lHeight = lineHeights[getFieldVal('typography[line_height]')]?.css || '1.6';

            const vars = {
                '--vi-bg': base.background,
                '--vi-surface': base.surface,
                '--vi-surface-muted': base.surface_muted,
                '--vi-nav-bg': base.surface,
                '--vi-text-primary': base.text_primary,
                '--vi-text-secondary': base.text_secondary,
                '--vi-primary': base.primary,
                '--vi-primary-text': base.primary_text,
                '--vi-accent': base.accent,
                '--vi-accent-text': base.accent_text,
                '--vi-border': base.border,
                '--vi-btn-bg': base.button_background,
                '--vi-btn-text': base.button_text,
                '--vi-link': base.link,
                '--vi-focus-ring': base.focus_ring,
                '--vi-font-heading': hFont,
                '--vi-font-body': bFont,
                '--vi-font-accent': aFont,
                '--vi-heading-weight': getFieldVal('typography[heading_weight]') || '600',
                '--vi-body-weight': getFieldVal('typography[body_weight]') || '400',
                '--vi-h1-size': hScale.h1,
                '--vi-h2-size': hScale.h2,
                '--vi-body-size': bSize,
                '--vi-letter-spacing': lSpace,
                '--vi-line-height': lHeight,
                '--vi-radius': palette.radius || '0.75rem',
            };

            return { vars, base, palette, appearanceMode, effectiveMode };
        };

        const updateContrastWarnings = (baseTokens) => {
            if (!contrastBanner || !contrastList || !baseTokens) return;
            const warnings = [];
            const pairs = [
                { label: 'Primary Text on Background', fg: baseTokens.text_primary, bg: baseTokens.background },
                { label: 'Secondary Text on Background', fg: baseTokens.text_secondary, bg: baseTokens.background },
                { label: 'Button Text on Primary Button', fg: baseTokens.button_text, bg: baseTokens.button_background },
            ];
            pairs.forEach((p) => {
                const ratio = contrastRatio(p.fg, p.bg);
                if (ratio < 4.5) {
                    const sugg = accessibleFg(p.bg);
                    warnings.push(`${p.label} contrast is ${ratio.toFixed(2)}:1 (below WCAG AA 4.5:1). Suggested readable text: ${sugg}`);
                }
            });

            if (warnings.length === 0) {
                contrastBanner.classList.add('hidden');
                contrastList.replaceChildren();
            } else {
                contrastList.replaceChildren(
                    ...warnings.map((w) => {
                        const li = document.createElement('li');
                        li.textContent = w;
                        return li;
                    })
                );
                contrastBanner.classList.remove('hidden');
            }
        };

        const applyVarsToTarget = (el, vars) => {
            if (!el || !vars) return;
            Object.entries(vars).forEach(([k, v]) => {
                el.style.setProperty(k, String(v));
            });
        };

        const syncStudioUi = () => {
            const result = computeVarsFromForm();
            if (!result) return;

            if (compareMode) {
                applyVarsToTarget(siteRoot, savedVars);
                if (activeLabelEl && savedLabel) {
                    activeLabelEl.textContent = `Comparing Saved: ${savedLabel}`;
                }
                return;
            }

            applyVarsToTarget(siteRoot, result.vars);
            applyVarsToTarget(sampleCard, result.vars);
            siteRoot.setAttribute('data-vi-palette', result.palette.key);
            siteRoot.setAttribute('data-vi-appearance', result.appearanceMode);

            if (activeLabelEl) {
                const modeTitle = result.appearanceMode.charAt(0).toUpperCase() + result.appearanceMode.slice(1);
                activeLabelEl.textContent = `Palette: ${result.palette.label} · ${modeTitle} (Live Preview)`;
            }

            updateContrastWarnings(result.base);
        };

        studioRoot.querySelectorAll('[data-palette-select]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-palette-select');
                if (!key || !palettes[key] || !paletteInput) return;
                paletteInput.value = key;
                studioRoot.querySelectorAll('[data-palette-select]').forEach((card) => {
                    const active = card.getAttribute('data-palette-select') === key;
                    card.setAttribute('aria-pressed', active ? 'true' : 'false');
                    card.classList.toggle('ring-2', active);
                    card.classList.toggle('ring-indigo-400', active);
                    card.classList.toggle('border-indigo-400', active);
                });
                compareMode = false;
                if (compareBtn) compareBtn.setAttribute('aria-pressed', 'false');
                syncStudioUi();
            });
        });

        studioRoot.querySelectorAll('[data-appearance-select]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-appearance-select');
                if (!mode || !appearanceInput) return;
                appearanceInput.value = mode;
                studioRoot.querySelectorAll('[data-appearance-select]').forEach((b) => {
                    const active = b.getAttribute('data-appearance-select') === mode;
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    b.classList.toggle('bg-indigo-500', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('bg-slate-950', !active);
                    b.classList.toggle('text-slate-300', !active);
                });
                compareMode = false;
                if (compareBtn) compareBtn.setAttribute('aria-pressed', 'false');
                syncStudioUi();
            });
        });

        studioRoot.querySelectorAll('[data-typo-preset-select]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-typo-preset-select');
                const preset = key ? presets[key] : null;
                if (!preset) return;
                if (presetInput) presetInput.value = preset.key;
                setFieldVal('typography[heading_font]', preset.heading_font);
                setFieldVal('typography[body_font]', preset.body_font);
                setFieldVal('typography[accent_font]', preset.accent_font);
                setFieldVal('typography[heading_weight]', preset.heading_weight);
                setFieldVal('typography[body_weight]', preset.body_weight);
                setFieldVal('typography[heading_scale]', preset.heading_scale);
                setFieldVal('typography[body_size]', preset.body_size);
                setFieldVal('typography[letter_spacing]', preset.letter_spacing);
                setFieldVal('typography[line_height]', preset.line_height);

                studioRoot.querySelectorAll('[data-typo-preset-select]').forEach((b) => {
                    const active = b.getAttribute('data-typo-preset-select') === key;
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    b.classList.toggle('border-indigo-400', active);
                    b.classList.toggle('bg-indigo-500/15', active);
                });
                compareMode = false;
                syncStudioUi();
            });
        });

        studioRoot.querySelectorAll('[data-typo-control]').forEach((sel) => {
            sel.addEventListener('change', () => {
                compareMode = false;
                syncStudioUi();
            });
        });

        studioRoot.querySelectorAll('[data-color-hex]').forEach((hexInput) => {
            const key = hexInput.getAttribute('data-color-hex');
            const picker = studioRoot.querySelector(`[data-color-picker="${key}"]`);
            hexInput.addEventListener('input', () => {
                if (clearColorsInput) clearColorsInput.value = '0';
                if (picker && isHex(hexInput.value)) {
                    picker.value = hexInput.value.toUpperCase();
                }
                compareMode = false;
                syncStudioUi();
            });
            if (picker) {
                picker.addEventListener('input', () => {
                    if (clearColorsInput) clearColorsInput.value = '0';
                    hexInput.value = picker.value.toUpperCase();
                    compareMode = false;
                    syncStudioUi();
                });
            }
        });

        const resetColorsBtn = studioRoot.querySelector('[data-reset-custom-colors]');
        if (resetColorsBtn) {
            resetColorsBtn.addEventListener('click', () => {
                studioRoot.querySelectorAll('[data-color-hex]').forEach((inp) => {
                    inp.value = '';
                });
                if (clearColorsInput) clearColorsInput.value = '1';
                compareMode = false;
                syncStudioUi();
            });
        }

        if (compareBtn) {
            compareBtn.addEventListener('click', () => {
                compareMode = !compareMode;
                compareBtn.setAttribute('aria-pressed', compareMode ? 'true' : 'false');
                compareBtn.textContent = compareMode ? 'Back to Live Studio Draft' : 'Compare vs Saved';
                syncStudioUi();
            });
        }

        syncStudioUi();
    }
});
