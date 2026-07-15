/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./*.html', './articles/**/*.{html,md}'],
  corePlugins: {
    preflight: false,
  },
};
