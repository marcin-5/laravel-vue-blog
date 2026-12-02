declare module '@fontsource-variable/*' {
    const content: string;
    export default content;
}

declare module '@fontsource/*' {
    const content: string;
    export default content;
}

declare module '*.css' {
    const content: string;
    export default content;
}

declare module '*.vue' {
    import type { DefineComponent } from 'vue';
    const component: DefineComponent;
    export default component;
}
