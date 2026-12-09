const path = require('path');
const webpack = require('webpack');

const isProd = process.env.NODE_ENV === 'production';

module.exports = {
    // mode & optimization.minimize bewusst Laravel Mix überlassen
    stats: {
        children: true,
        warnings: false,
    },
    module: {
        rules: []
    },
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources/js'),
            'L@': path.resolve(__dirname, 'resources/js/Libs'),
            'css@': path.resolve(__dirname, 'resources/css'),
            'v@': path.resolve(__dirname, 'resources/js/vue'),
            'store@': path.resolve(__dirname, 'resources/js/vue/store'),
            'm@': path.resolve(__dirname, 'resources/js/vue/mixins'),
            'c@': path.resolve(__dirname, 'resources/js/vue/components'),
        },
    },
    plugins: [
        new webpack.DefinePlugin({
            __VUE_OPTIONS_API__: JSON.stringify(true),
            __VUE_PROD_DEVTOOLS__: JSON.stringify(false),
            __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: JSON.stringify(!isProd),
        }),
    ],
};
