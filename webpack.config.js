const path = require('path'),
    webpack = require('webpack'),
    TerserPlugin = require('terser-webpack-plugin');

module.exports = {
    optimization: {
        minimize: false,
        minimizer: [new TerserPlugin()],
    },
    module: {
        rules: [
            {
                test: /\.scss$/,
                loader: 'sass-loader',
                options: {
                    additionalData: `@use "include-media/dist/_include-media.scss" as *;`,
                }
            }
        ]
    },
    stats: {
        children: true,
        warnings: false,
    },
    resolve: {
        alias: {
            vue$: path.resolve(__dirname, 'node_modules/vue/dist/vue.esm-bundler.js'),
            '@': path.resolve('resources/js'),
            'L@': path.resolve('resources/js/Libs'),
            'css@': path.resolve('resources/css'),
            'v@': path.resolve('resources/js/vue'),
            'store@': path.resolve('resources/js/vue/store'),
            'm@': path.resolve('resources/js/vue/mixins'),
            'c@': path.resolve('resources/js/vue/components'),
        },
    },
    plugins: [
        new webpack.DefinePlugin({
            __VUE_OPTIONS_API__: 'true',
            __VUE_PROD_DEVTOOLS__: 'false',
            __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: 'false'
        })
    ]
};
