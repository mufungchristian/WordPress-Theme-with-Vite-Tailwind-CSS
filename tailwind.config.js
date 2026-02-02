/** @type {import('tailwindcss').Config} */
export default {
    content: [
      "./*.php",
      "./inc/**/*.php",
      "./template-parts/**/*.php",
      "./src/**/*.{js,jsx,ts,tsx}",
    ],
    theme: {
      extend: {},
    },
    plugins: [],
  }