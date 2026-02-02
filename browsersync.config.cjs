module.exports = {
  proxy: "http://ch2.local/",
  files: [
    './**/*.php',
    './src/**/*.js',
    './src/**/*.css'
  ],
  open: false,
  notify: false,
  ui: false,
  watch: true,
  port: 3001,
  socket: {
    domain: 'localhost:3001'
  },
  // Add middleware to handle CORS
  middleware: function (req, res, next) {
    res.setHeader('Access-Control-Allow-Origin', '*');
    next();
  }
};