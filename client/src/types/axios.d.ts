import "axios";

declare module "axios" {
  export interface AxiosRequestConfig {

    skipPostToast?: boolean;
  }
}
