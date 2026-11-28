export interface AuthenticatedDownloadHttpClient {
  get(url: string, config: { responseType: 'blob' }): Promise<{ data: Blob }>;
}

export interface BrowserDownloadAdapter {
  createObjectUrl(blob: Blob): string;
  download(url: string, filename: string): void;
  revokeObjectUrl(url: string): void;
}

const browserDownloadAdapter: BrowserDownloadAdapter = {
  createObjectUrl(blob: Blob): string {
    return URL.createObjectURL(blob);
  },
  download(url: string, filename: string): void {
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
  },
  revokeObjectUrl(url: string): void {
    URL.revokeObjectURL(url);
  },
};

export async function downloadAuthenticatedExtension(
  httpClient: AuthenticatedDownloadHttpClient,
  browser: BrowserDownloadAdapter = browserDownloadAdapter,
): Promise<void> {
  const response = await httpClient.get('/search-assistant/download-extension-zip', {
    responseType: 'blob',
  });
  const objectUrl = browser.createObjectUrl(response.data);

  try {
    browser.download(objectUrl, 'palu-maps-extension.zip');
  } finally {
    browser.revokeObjectUrl(objectUrl);
  }
}
