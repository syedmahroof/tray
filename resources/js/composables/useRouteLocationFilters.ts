import { computed, ref } from 'vue';
import type { ActiveFilter } from '@/lib/activeFilters';
import type {
    NamedOption,
    PlaceFilterOptions,
    PlaceFilterValues,
} from '@/types';

/** The sentinel the place pickers use for "don't filter by this". */
const ALL = 'all';

type PlaceFilterKey = keyof PlaceFilterValues;

const KEYS: PlaceFilterKey[] = [
    'country_id',
    'state_id',
    'district_id',
    'location_id',
    'route_id',
];

/**
 * Hold the country/state/district/location/route filters a listing screen
 * shares with `RouteLocationFilters`, and translate them to query params.
 *
 * @param filters The filter values the server echoed back to the page.
 */
export function useRouteLocationFilters(
    filters: Partial<Record<PlaceFilterKey, string | number>>,
) {
    const blank = () =>
        Object.fromEntries(
            KEYS.map((key) => [key, ALL]),
        ) as unknown as PlaceFilterValues;

    const place = ref<PlaceFilterValues>(
        Object.fromEntries(
            KEYS.map((key) => [key, filters[key] ? String(filters[key]) : ALL]),
        ) as unknown as PlaceFilterValues,
    );

    /** The chosen places as query params, dropping the "all" sentinel. */
    const placeQuery = computed(
        () =>
            Object.fromEntries(
                KEYS.map((key) => [
                    key,
                    place.value[key] !== ALL ? place.value[key] : undefined,
                ]),
            ) as Record<PlaceFilterKey, string | undefined>,
    );

    const placeIsActive = computed(() =>
        KEYS.some((key) => place.value[key] !== ALL),
    );

    /** The chosen places as tags that can be removed one by one. */
    const activePlaces = (options: PlaceFilterOptions): ActiveFilter[] => {
        const tiers: [PlaceFilterKey, string, NamedOption[]][] = [
            ['country_id', 'Country', options.countries],
            ['state_id', 'State', options.states],
            ['district_id', 'District', options.districts],
            ['location_id', 'Location', options.locations],
            ['route_id', 'Route', options.routes],
        ];

        return tiers
            .filter(([key]) => place.value[key] !== ALL)
            .map(([key, label, items]) => ({
                label,
                value:
                    items.find((item) => String(item.id) === place.value[key])
                        ?.name ?? place.value[key],
                clear: () => {
                    place.value = { ...place.value, [key]: ALL };
                },
            }));
    };

    const resetPlace = () => {
        place.value = blank();
    };

    return { place, placeQuery, placeIsActive, activePlaces, resetPlace };
}
