<template>
	<TimelineContainer class="explore-people">
		<div class="people-search" role="search">
			<QuickSearch v-on:cancel="handleSearchCancel" v-model.lazy="peopleSearchQuery" v-bind:placeholder="$t('labels.search')"></QuickSearch>
		</div>
		<template v-if="state.isLoading">
			<PeopleListItemSkeleton v-for="i in 15" v-bind:key="i"></PeopleListItemSkeleton>
		</template>
		<template v-else-if="state.isEmpty">
			<div class="people-empty" role="status">
				<SvgIcon name="users-03" type="line" classes="size-8" />
				<p class="text-lab-sc text-par-s text-center">
					{{ $t('empty_state.empty') }}
				</p>
			</div>
		</template>
		<template v-else>
			<template v-if="state.isSearchLoading">
				<PeopleListItemSkeleton v-for="i in 15" v-bind:key="i"></PeopleListItemSkeleton>
			</template>

			<div v-else class="block">
				<template v-if="people.length" v-for="(userData, index) in people" v-bind:key="userData.id">
					<PeopleListItem v-bind:userData="userData"></PeopleListItem>

					<!-- Show ad card every 15 posts -->
                    <template v-if="(index + 1) % 15 === 0">
						<AdCard v-bind:key="index"></AdCard>
						<Border height="h-2" opacity="opacity-30"></Border>
					</template>
				</template>

				<div v-else class="people-empty" role="status">
					<SvgIcon name="search-lg" classes="size-8" />
					<p class="text-lab-sc text-par-s text-center">
						{{ $t('empty_state.explore.people.filter') }}
					</p>
				</div>
			</div>

			<div v-if="state.isLoadingContent">
				<div class="flex justify-center my-4">
					<div class="colibri-primary-animation"></div>
				</div>
			</div>
		</template>
	</TimelineContainer>
</template>

<script>
	import { defineComponent, reactive, onMounted, ref, watch, computed } from 'vue';
	import { useExplorePeopleStore } from '@M/store/explore/people.store.js';
	import { useInfiniteScroll } from '@/kernel/vue/composables/infinite-scroll/index.js';

	import TimelineContainer from '@M/components/timeline/feed/TimelineContainer.vue';
	import PeopleListItem from '@M/components/people/PeopleListItem.vue';
	import PeopleListItemSkeleton from '@M/components/people/PeopleListItemSkeleton.vue';

	import QuickSearch from '@M/components/general/search/QuickSearch.vue';
	import AdCard from '@M/components/ads/AdCard.vue';

	export default defineComponent({
		setup: function() {
			const peopleSearchQuery = ref('');
			
			const state = reactive({
				noMoreContent: false,
                isLoadingContent: false,
				isEmpty: false,
				isLoading: true,
				isSearchLoading: false
			});

			const people = computed(() => {
				return explorePeopleStore.people;
			});

			const explorePeopleStore = useExplorePeopleStore();

			onMounted(async () => {
				// Reset filter on mount.
				// Because there can be a filter applied from the previous visits.

				explorePeopleStore.resetFilter();

				await explorePeopleStore.fetchPeople();

				debounce(() => {
                    if(! people.value.length) {
                        state.isEmpty = true;
                    }
                }, 500);

                state.isLoading = false;
			});

			watch(peopleSearchQuery, () => {
                explorePeopleStore.filter.query = peopleSearchQuery.value;

                debounce(async () => {
                    await applyFilters();
                }, 500);
            });

			const applyFilters = async () => {
				explorePeopleStore.filter.page = 1;
				state.noMoreContent = false;
				state.isSearchLoading = true;
				await explorePeopleStore.fetchPeople();
				state.isSearchLoading = false;
			}

			useInfiniteScroll({
				callback: () => {
					debounce(async () => {
                        if(! state.isLoadingContent && ! state.noMoreContent && people.value.length) {
                            state.isLoadingContent = true;

                            explorePeopleStore.filter.page += 1;

                            state.noMoreContent = (! await explorePeopleStore.loadMorePeople());

                            state.isLoadingContent = false;
                        }
                    }, 200);
				}
			});

			return {
				people: people,
				state: state,
				peopleSearchQuery: peopleSearchQuery,
				handleSearchCancel: () => {
					peopleSearchQuery.value = '';
				}
			};
		},
		components: {
			TimelineContainer: TimelineContainer,
			PeopleListItem: PeopleListItem,
			QuickSearch: QuickSearch,
			PeopleListItemSkeleton: PeopleListItemSkeleton,
			AdCard: AdCard
		}
	});
</script>
