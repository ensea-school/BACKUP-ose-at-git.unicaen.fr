<template>
    <prime v-for="(prime, index) in primes" :canGerer="canGerer" :lectureSeule="lectureSeule" :intervenant="this.intervenant"
           :numero="index"
           :prime="prime"
           @reload="reload"></prime>
    <div v-if="!load" class="text-secondary text-center fs-6   " style="text-align:center;"> Chargement en cours...<br/><br/></div>
    <div v-if="primes.length == 0 && load" class="text-secondary text-center fs-6   " style="text-align:center;"> Aucune indemnité de fin de contrat
        actuellement...<br/><br/></div>
    <div v-if="this.missionsWithoutPrime > 0 && this.canGerer">
        <a :href="ajoutUrl" class=" btn btn-primary" @click.prevent="ajout">Créer une nouvelle indemnité</a>
    </div>
</template>

<script>

import prime from './Prime.vue';

export default {
    components: {
        prime
    },
    props: {
        intervenant: {type: Number, required: true},
        numero: {type: Number, required: false},
        missionsWithoutPrime: {type: Number, required: false},
        canGerer: {type: Boolean, required: false},
        // Étape en lecture seule (contraintes du workflow non remplies) : aucune action
        lectureSeule: {type: Boolean, required: false, default: false},

    },
    data()
    {

        return {
            load: false,
            dejaCharge: false,
            primes: [],
            ajoutUrl: unicaenVue.url('prime/:intervenant/saisie/', {intervenant: this.intervenant})
        };
    },
    mounted()
    {

        this.reload();
        console.log(this.primes.length)
    },

    methods: {
        ajout(event)
        {
            modAjax(event.currentTarget, (widget) => {
                this.reload();
            });
        },

        reload()
        {
            this.load = false;
            this.primes = [];
            unicaenVue.axios.get(
                unicaenVue.url("prime/:intervenant/liste", {intervenant: this.intervenant})
            ).then(response => {
                this.primes = response.data;
                this.load = true;

                if (this.dejaCharge) {
                    // Après une action (déclaration, validation, refus...), le workflow a pu évoluer :
                    // mise à jour du menu de gauche et du bouton de la feuille de route
                    $("#sidebar").refresh();
                    window.dispatchEvent(new CustomEvent("Workflow/Nav.refresh"));
                }
                this.dejaCharge = true;
            });
        },

    }
}
</script>

<style scoped>

</style>