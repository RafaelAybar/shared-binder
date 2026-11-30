// Lo que comparte HandleInertiaRequests::share(), no el modelo entero.
export type User = {
    id: number;
    nombre: string;
    nombre_usuario: string;
    email: string;
    email_verified_at: string | null;
};

export type Auth = {
    user: User | null;
};
