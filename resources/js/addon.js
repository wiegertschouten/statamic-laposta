import LapostaConnector from './LapostaConnector.vue';

Statamic.booting(() => {
    Statamic.component('laposta-connector', LapostaConnector);
});
