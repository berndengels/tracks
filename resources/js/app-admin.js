try {
    //	require('bootstrap');
//    require('bootstrap/js/dist/carousel');
    require('bootstrap/js/dist/offcanvas');
// require('bootstrap/js/dist/alert');
    require('bootstrap/js/dist/button');
    require('bootstrap/js/dist/collapse');
    require('bootstrap/js/dist/dropdown');
// require('bootstrap/js/dist/modal');
// require('bootstrap/js/dist/popover');
// require('bootstrap/js/dist/scrollspy');
//    require('bootstrap/js/dist/tab');
// require('bootstrap/js/dist/toast');
    require('bootstrap/js/dist/tooltip');
} catch (e) {
    console.error(e)
}
import axios from "axios";
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.baseURL = process.env.MIX_API_URL;
axios.defaults.withCredentials = true;
window.axios = axios;

import Sortable from 'sortablejs';
window.Sortable = Sortable;
window.$ = window.jQuery = jQuery = $ = require('jquery');

import Edit from "L@/Edit";
window.Edit = global.Edit = new Edit;

if($('[name="csrf-token"]').is(":visible")) {
    const csrfToken = $('[name="csrf-token"]').attr('content');
    $.ajaxSetup({
        headers: {'X-CSRF-Token': csrfToken},
    });
    window.csrfToken = csrfToken;
}
$(document).ajaxError(function( event, xhr, settings, thrownError ) {
    console.error('xhr', xhr);
});

import { createApp } from 'vue';
import AdminRouteEdit from "c@/AdminRouteEdit.vue";
import AdminRouteCreate from "c@/AdminRouteCreate.vue";
//import AdminRouteEditMap from "c@/AdminRouteEditMap.vue";

const app = createApp({}),
    compAdminRouteEdit= app.component('admin-route-edit', AdminRouteEdit),
    compAdminRouteCreate= app.component('admin-route-create', AdminRouteCreate);
//    compAdminRouteEditMap= app.component('admin-route-edit-map', AdminRouteEditMap);

$(document).ready(() => {
    if($('#app').is(':visible')) {
//        compAdminRouteEditMap.mount('#app')
        compAdminRouteCreate.mount('#app');
    }
    if($('#appAdminRouteEdit')) {
        compAdminRouteEdit.mount('#appAdminRouteEdit');
    }
    $(".delSoft,.delsoft").click(()=> {
        return confirm("Daten wirklich löschen");
    });
});
