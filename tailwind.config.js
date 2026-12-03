/** House palette only. Build with: npx tailwindcss@3 -c tailwind.config.js -i resources/css/app.css -o public/css/app.css --minify */
module.exports = {
  content: ['./resources/views/**/*.blade.php'],
  theme: {
    colors: {
      transparent: 'transparent', current: 'currentColor',
      brand: '#3368A0', 'brand-ink': '#22456B', sky: '#66A3BF', mist: '#C8DFDB',
      cream: '#F2EFE7', surface: '#FFFFFF', text: '#1C2B38', muted: '#5C6B78',
      line: '#E3DDD0', danger: '#A8453C', warn: '#B07A2A', ok: '#4E7F63',
    },
    extend: { fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] } },
  },
};
