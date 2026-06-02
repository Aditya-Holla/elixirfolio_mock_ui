// ElixirFolio overrides the base Nuxt UI theme. We lean on a warm neutral and a
// green primary so the few Nuxt UI components we use (buttons, inputs, toasts)
// sit naturally inside the editorial theme. Most surfaces are styled directly
// with the design tokens in app/assets/styles/main.css.
export default defineAppConfig({
  ui: {
    colors: {
      primary: 'green',
      secondary: 'yellow',
      neutral: 'stone',
    },
    button: {
      slots: {
        base: 'font-sans font-medium rounded-xl disabled:opacity-50',
      },
    },
  },
})
