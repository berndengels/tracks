const mix = require('laravel-mix'),
    matchesScss = (condition) => {
        if (!condition) return false;
        if (condition instanceof RegExp) return condition.test('dummy.scss');
        if (Array.isArray(condition)) return condition.some(matchesScss);
        if (typeof condition === 'string') return condition.endsWith('.scss');
        if (typeof condition === 'function') return condition('dummy.scss');
        return false;
    };

mix.disableNotifications();
mix.autoload({
    jquery: ['jQuery', '$'],
})
    .webpackConfig(require('./webpack.config'))
    .override((config) => {
        for (const rule of config.module.rules) {
            if (!matchesScss(rule.test)) continue;
            const entries = rule.oneOf
                ? rule.oneOf.flatMap((branch) => branch.use || [])
                : rule.use || [];

            for (const entry of entries) {
                if (typeof entry === 'object' && entry.loader?.includes('sass-loader')) {
                    entry.options = {
                        ...entry.options,
                        additionalData: (content, loaderContext) => {
                            if (loaderContext.resourcePath.includes('include-media')) {
                                return content;
                            }
                            return `@use "include-media/dist/_include-media.scss" as *;\n${content}`;
                        },
                    };
                }
            }
        }
    })
    .copy('node_modules/@fortawesome/fontawesome-free/webfonts', 'public/webfonts')
    .copy('node_modules/leaflet/dist/images', 'public/images')
    .copy('node_modules/leaflet.markercluster/dist', 'public/leaflet.markercluster')
    .copy('node_modules/leaflet.measurecontrol/images', 'public/images')
    .copy('resources/assets/favicons', 'public/')
    .css('resources/css/tracks.css', 'public/css')
    .js('resources/js/app.js', 'public/js')
    .js('resources/js/app-admin.js', 'public/js')
    .sass('resources/sass/app.scss', 'public/css')
    .options({ processCssUrls: false })
    .vue({ version: 3 });
