/**
 * Where to go after logging in: the page the user asked for before the login
 * (the `redirect` query), if it is a page of this site, or the account.
 * A full URL or a protocol-relative "//other.site" is refused, so a crafted
 * login link cannot send the user to another website (open redirect).
 */
export const safeRedirect = (target) => {
  if (typeof target === 'string' && /^\/(?![/\\])/.test(target)) {
    return target;
  }

  return { name: 'AccountHome' };
};
