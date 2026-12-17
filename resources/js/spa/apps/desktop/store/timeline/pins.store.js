import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

export const usePinsStore = defineStore('pins_store', {
	deleteAware: true,
    state: function() {
        return {
            posts: [],
            generation: 0
        }
    },
    actions: {
        invalidatePins: function() {
            this.generation++;
            this.posts = [];
        },
        fetchGlobalPins: function() {
            const generation = this.generation;
            colibriAPI().pins().getFrom('posts/global').then((response) => {
                if (generation === this.generation) this.posts = response.data.data;
            }).catch((error) => {
                if (generation === this.generation) this.posts = [];
            });
        }
    }
})
