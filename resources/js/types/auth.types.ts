export interface LoginProps {
    status?: string;
    canResetPassword: boolean;
}

export interface RegisterProps {
    registrationEnabled: boolean;
    registrationAction?: string;
    groupName?: string;
}

export interface ResetPasswordProps {
    token: string;
    email: string;
}
