<script setup>
import { ref, watch, computed } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false
    },

    discipline: {
        type: Object,
        default: null
    },

    // libellés paramétrés des champs autres, indexés par numéro (1 à 5)
    libellesAutres: {
        type: [Object, Array],
        default: () => ({})
    }
});

const champsAutres = computed(() =>
    [1, 2, 3, 4, 5]
        .filter(numero => props.libellesAutres?.[numero])
        .map(numero => ({ key: `autre${numero}`, label: props.libellesAutres[numero] }))
);

const emit = defineEmits(['close', 'save']);

const formulaire = ref({
    sourceCode: '',
    libelleCourt: '',
    libelleLong: '',
    autre1: '',
    autre2: '',
    autre3: '',
    autre4: '',
    autre5: ''
});

watch(
    () => props.discipline,
    (discipline) => {
        formulaire.value = discipline
            ? { ...discipline }
            : {
                sourceCode: '',
                libelleCourt: '',
                libelleLong: '',
                autre1: '',
                autre2: '',
                autre3: '',
                autre4: '',
                autre5: ''
            };
    },
    { immediate: true }
);

function enregistrer() {

    emit('save', formulaire.value);
    emit('close');
}
</script>

<template>
    <div
        v-if="show"
        class="modal-overlay"
        @click.self="emit('close')"
    >
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h2 class="modal-title">
                        Ajout d'une discipline
                    </h2>

                    <button
                        type="button"
                        class="btn-close"
                        @click="emit('close')"
                    ></button>
                </div>

                <div class="modal-body">

                    <div class="mb-2">
                        <label class="form-label">
                            Code
                        </label>

                        <input
                            v-model="formulaire.sourceCode"
                            type="text"
                            class="form-control"
                        >
                    </div>

                    <div class="mb-2">
                        <label class="form-label">
                            Libellé court
                        </label>

                        <input
                            v-model="formulaire.libelleCourt"
                            type="text"
                            class="form-control"
                        >
                    </div>

                    <div class="mb-2">
                        <label class="form-label">
                            Libellé long
                        </label>

                        <input
                            v-model="formulaire.libelleLong"
                            type="text"
                            class="form-control"
                        >
                    </div>

                    <div
                        v-for="champ in champsAutres"
                        :key="champ.key"
                        class="mb-2"
                    >
                        <label class="form-label">
                            {{ champ.label }}
                        </label>

                        <input
                            v-model="formulaire[champ.key]"
                            type="text"
                            class="form-control"
                        >
                    </div>

                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-primary"
                        @click="enregistrer"
                    >
                        Enregistrer
                    </button>

                    <button
                        type="button"
                        class="btn btn-secondary"
                        @click="emit('close')"
                    >
                        Fermer
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>

<style scoped>
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);

    display: flex;
    align-items: center;
    justify-content: center;

    z-index: 99999;
}
</style>