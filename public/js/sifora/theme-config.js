/* SIFORA theme: "Indigo Aurora" - konfigurasi Tailwind bersama untuk semua halaman.
   Ubah warna / radius / bayangan di sini, otomatis berlaku di seluruh halaman. */
tailwind.config = {
  darkMode: "class",
  theme: {
    extend: {
      colors: {
        "background": "#f4f5fb", "surface": "#f4f5fb", "surface-bright": "#fafaff",
        "surface-dim": "#d6d8ec", "surface-variant": "#e3e5f6", "surface-tint": "#5b5be6",
        "surface-container-lowest": "#ffffff", "surface-container-low": "#f4f4ff",
        "surface-container": "#ecedfb", "surface-container-high": "#e3e5f8",
        "surface-container-highest": "#d9dcf3",
        "on-surface": "#1b1b3a", "on-surface-variant": "#5a5c7c", "on-background": "#1b1b3a",
        "outline": "#8b8dab", "outline-variant": "#dcdef0",
        "inverse-surface": "#26264d", "inverse-on-surface": "#eef0ff", "inverse-primary": "#c7d2fe",
        "primary": "#1e1b4b", "on-primary": "#ffffff",
        "primary-container": "#2e2a8c", "on-primary-container": "#c7d2fe",
        "primary-fixed": "#e0e7ff", "primary-fixed-dim": "#c7d2fe",
        "on-primary-fixed": "#1e1b4b", "on-primary-fixed-variant": "#3f3d8f",
        "secondary": "#4f46e5", "on-secondary": "#ffffff",
        "secondary-container": "#6366f1", "on-secondary-container": "#ffffff",
        "secondary-fixed": "#e0e7ff", "secondary-fixed-dim": "#a5b4fc",
        "on-secondary-fixed": "#1e1b4b", "on-secondary-fixed-variant": "#3730a3",
        "tertiary": "#0f766e", "on-tertiary": "#ffffff",
        "tertiary-container": "#063b38", "on-tertiary-container": "#0d9488",
        "tertiary-fixed": "#ccfbf1", "tertiary-fixed-dim": "#5eead4",
        "on-tertiary-fixed": "#042f2e", "on-tertiary-fixed-variant": "#0f766e",
        "error": "#e5484d", "on-error": "#ffffff",
        "error-container": "#ffe4e4", "on-error-container": "#9b1c1f"
      },
      borderRadius: {
        "DEFAULT": "0.5rem", "md": "0.625rem", "lg": "0.75rem", "xl": "1.25rem",
        "2xl": "1.5rem", "3xl": "2rem", "full": "9999px"
      },
      boxShadow: {
        "sm": "0 1px 2px rgba(30,27,75,.04), 0 3px 10px -3px rgba(30,27,75,.07)",
        "DEFAULT": "0 1px 2px rgba(30,27,75,.05), 0 6px 16px -6px rgba(30,27,75,.10)",
        "md": "0 2px 4px rgba(30,27,75,.04), 0 10px 24px -8px rgba(30,27,75,.12)",
        "lg": "0 4px 8px rgba(30,27,75,.04), 0 18px 36px -12px rgba(30,27,75,.16)",
        "xl": "0 8px 16px rgba(30,27,75,.05), 0 28px 56px -16px rgba(30,27,75,.24)"
      },
      spacing: {
        "space-xs": "0.25rem", "space-sm": "0.5rem", "space-md": "1rem", "space-lg": "1.5rem",
        "space-xl": "2rem", "gutter": "1.5rem", "gutter-mobile": "1rem",
        "margin": "2rem", "margin-mobile": "1rem"
      },
      fontFamily: {
        "display": ["Plus Jakarta Sans"], "display-mobile": ["Plus Jakarta Sans"],
        "headline-lg": ["Plus Jakarta Sans"], "headline-lg-mobile": ["Plus Jakarta Sans"],
        "headline-md": ["Plus Jakarta Sans"], "headline-sm": ["Plus Jakarta Sans"],
        "body-lg": ["Plus Jakarta Sans"], "body-md": ["Plus Jakarta Sans"], "body-sm": ["Plus Jakarta Sans"],
        "label-lg": ["Plus Jakarta Sans"], "label-md": ["Plus Jakarta Sans"], "label-sm": ["Plus Jakarta Sans"]
      },
      fontSize: {
        "display": ["36px", { lineHeight: "44px", letterSpacing: "-0.025em", fontWeight: "800" }],
        "display-mobile": ["28px", { lineHeight: "36px", letterSpacing: "-0.02em", fontWeight: "800" }],
        "headline-lg": ["30px", { lineHeight: "38px", letterSpacing: "-0.02em", fontWeight: "700" }],
        "headline-lg-mobile": ["24px", { lineHeight: "32px", letterSpacing: "-0.015em", fontWeight: "700" }],
        "headline-md": ["20px", { lineHeight: "28px", letterSpacing: "-0.015em", fontWeight: "600" }],
        "headline-sm": ["16px", { lineHeight: "24px", letterSpacing: "-0.01em", fontWeight: "600" }],
        "body-lg": ["16px", { lineHeight: "26px", fontWeight: "400" }],
        "body-md": ["14px", { lineHeight: "20px", fontWeight: "400" }],
        "body-sm": ["12px", { lineHeight: "18px", fontWeight: "400" }],
        "label-lg": ["14px", { lineHeight: "20px", letterSpacing: "0.01em", fontWeight: "600" }],
        "label-md": ["12px", { lineHeight: "16px", letterSpacing: "0.02em", fontWeight: "600" }],
        "label-sm": ["11px", { lineHeight: "14px", letterSpacing: "0.04em", fontWeight: "600" }]
      }
    }
  }
};
