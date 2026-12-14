import { onMounted, onScopeDispose, ref, type Ref } from 'vue';

export function useCssVariables(variableNames: string[], targetElement?: Ref<HTMLElement | null>) {
    const variables = ref<Record<string, string>>({});

    const updateVariables = () => {
        const style = getComputedStyle(targetElement?.value ?? document.documentElement);
        variables.value = Object.fromEntries(variableNames.map((name) => [name, style.getPropertyValue(name).trim()]));
    };

    let observer: MutationObserver | null = null;

    onMounted(() => {
        updateVariables();

        // Monitor dark mode changes via MutationObserver on <html> class
        observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                    updateVariables();
                }
            });
        });

        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });
    });

    onScopeDispose(() => {
        observer?.disconnect();
    });

    return {
        variables,
        updateVariables,
    };
}
