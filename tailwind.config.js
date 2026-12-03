/** House palette only. Build with: npx tailwindcss@3 -c tailwind.config.js -i resources/css/app.css -o public/css/app.css --minify */
module.exports = {
  content: ['./resources/views/**/*.blade.php'],
  theme: {
    colors: {
      transparent: 'transparent', current: 'currentColor',
      brand: '#2B2F63', 'brand-ink': '#1B1E45', sky: '#5A62A0', mist: '#E7E8F2',
      cream: '#F5F5F8', surface: '#FFFFFF', text: '#22232E', muted: '#6E7080',
      line: '#E3E3EA', danger: '#A8453C', warn: '#B07A2A', ok: '#4E7F63',
    },
    extend: { fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] } },
  },
};
