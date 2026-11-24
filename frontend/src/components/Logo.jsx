import { Link } from 'react-router-dom';

export default function Logo({ to = '/' }) {
  return (
    <Link to={to} className="whitespace-nowrap text-[19px] font-extrabold tracking-[-0.3px] text-ink no-underline">
      Ad<b className="text-accent">Scope</b> Wall
    </Link>
  );
}
