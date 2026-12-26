import type { Ref } from 'vue';
import { formatDate } from '@/lib/utils';
import type { NamedOption } from '@/types';

/** A filter that is switched on, shown as a tag that can be removed. */
export type ActiveFilter = {
    label: string;
    value: string;
    clear: () => void;
};

export type FilterOption = { value: string; label: string };

export const asFilterOptions = (items: NamedOption[]): FilterOption[] =>
    items.map((item) => ({ value: String(item.id), label: item.name }));

/** A picker's tag, or nothing while it is on "all". */
export const pickedFilter = (
    label: string,
    model: Ref<string>,
    options: FilterOption[],
): ActiveFilter[] =>
    model.value === 'all'
        ? []
        : [
              {
                  label,
                  value:
                      options.find((option) => option.value === model.value)
                          ?.label ?? model.value,
                  clear: () => (model.value = 'all'),
              },
          ];

export const dateFilter = (
    label: string,
    model: Ref<string>,
): ActiveFilter[] =>
    model.value
        ? [
              {
                  label,
                  value: formatDate(model.value),
                  clear: () => (model.value = ''),
              },
          ]
        : [];
